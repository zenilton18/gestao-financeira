<?php

namespace App\Services\Catalogo;

use App\Models\CatalogoProduto;
use App\Models\CatalogoVariacao;
use App\Models\CatalogoVinculo;
use App\Models\Loja;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Importa o catálogo de uma loja (qualquer marketplace).
 *
 * O SKU do vendedor é a "cola" entre as lojas: a mesma variação física tem
 * o mesmo SKU do vendedor em todas as contas. Cada loja tem o seu próprio
 * ID de SKU, que vira um vínculo (loja + ID → variação do catálogo).
 *
 * Se uma variação repetida ficar sem nenhum vínculo depois da importação,
 * ela é juntada à variação certa (o custo é aproveitado) e removida.
 *
 * Linha esperada: produto_externo, nome_produto, sku_externo, variacao, sku_vendedor, imagem.
 */
class ImportadorCatalogo
{
    private array $resultado;

    /** produto_externo => id do produto no catálogo */
    private array $grupos = [];

    /** tiktok | mercadolivre | shopee — gravado em cada vínculo */
    private ?string $marketplace = null;

    public function importar(array $linhas, Loja $loja, ?string $marketplace = null): array
    {
        $this->marketplace = $marketplace;
        $this->resultado = [
            'variacoes' => count($linhas),
            'vinculos_novos' => 0,
            'variacoes_novas' => 0,
            'produtos_novos' => 0,
            'juntadas' => 0,
            'sem_sku_vendedor' => 0,
            'fotos' => 0,
        ];
        $this->grupos = [];

        DB::transaction(function () use ($linhas, $loja) {
            // 1ª passada: o que já existe (pelo SKU do vendedor ou pelo vínculo)
            $pendentes = [];
            foreach ($linhas as $linha) {
                $variacao = $this->acharExistente($linha, $loja);
                $variacao ? $this->vincular($linha, $variacao, $loja) : $pendentes[] = $linha;
            }

            // 2ª passada: variações novas, no produto do mesmo anúncio quando ele já existe
            foreach ($pendentes as $linha) {
                $this->vincular($linha, $this->criarVariacao($linha), $loja);
            }
        });

        foreach ($linhas as $linha) {
            $this->baixarFoto($linha);
        }

        return $this->resultado;
    }

    private function acharExistente(array $linha, Loja $loja): ?CatalogoVariacao
    {
        $skuVendedor = $this->sku($linha);

        if ($skuVendedor === null) {
            $this->resultado['sem_sku_vendedor']++;
        }

        // 1º o vínculo que já existe: respeita junções feitas à mão em "Juntar com…"
        $vinculo = CatalogoVinculo::with('variacao')
            ->where('loja_id', $loja->id)
            ->where('sku_marketplace', $linha['sku_externo'])
            ->first();

        if ($vinculo) {
            // variação ainda sem SKU (criada pelos pedidos): junta com a que tem o mesmo SKU,
            // ou passa a usar o SKU do vendedor. Variação que já tem SKU próprio não é tocada.
            if ($skuVendedor !== null && $vinculo->variacao->sku === null) {
                $mesmoSku = CatalogoVariacao::where('sku', $skuVendedor)->first();

                if ($mesmoSku) {
                    return $mesmoSku;
                }

                $vinculo->variacao->update(['sku' => $skuVendedor]);
            }

            return $vinculo->variacao;
        }

        // 2º anúncio novo nesta conta: junta com a variação que já tem o mesmo SKU do vendedor
        return $skuVendedor !== null ? CatalogoVariacao::where('sku', $skuVendedor)->first() : null;
    }

    private function criarVariacao(array $linha): CatalogoVariacao
    {
        $produtoId = $this->grupos[$linha['produto_externo']] ?? null;

        if (!$produtoId) {
            $produto = CatalogoProduto::firstOrCreate(['nome' => $linha['nome_produto']]);
            $this->resultado['produtos_novos'] += $produto->wasRecentlyCreated ? 1 : 0;
            $produtoId = $produto->id;
        }

        $this->resultado['variacoes_novas']++;

        return CatalogoVariacao::create([
            'catalogo_produto_id' => $produtoId,
            'nome' => $linha['variacao'] ?: $linha['nome_produto'],
            'sku' => $this->sku($linha),
        ]);
    }

    private function vincular(array $linha, CatalogoVariacao $variacao, Loja $loja): void
    {
        $this->grupos[$linha['produto_externo']] ??= $variacao->catalogo_produto_id;

        $vinculo = CatalogoVinculo::where('loja_id', $loja->id)
            ->where('sku_marketplace', $linha['sku_externo'])
            ->first();

        if (!$vinculo) {
            CatalogoVinculo::create([
                'loja_id' => $loja->id,
                'marketplace' => $this->marketplace,
                'sku_marketplace' => $linha['sku_externo'],
                'catalogo_variacao_id' => $variacao->id,
            ]);
            $this->resultado['vinculos_novos']++;

            return;
        }

        if ($this->marketplace && !$vinculo->marketplace) {
            $vinculo->update(['marketplace' => $this->marketplace]);
        }

        if ($vinculo->catalogo_variacao_id !== $variacao->id) {
            $antiga = $vinculo->variacao;
            $vinculo->update(['catalogo_variacao_id' => $variacao->id]);
            $this->juntar($antiga, $variacao);
        }
    }

    /** Junta a variação repetida na certa: aproveita o custo e remove a que sobrou. */
    private function juntar(CatalogoVariacao $antiga, CatalogoVariacao $certa): void
    {
        if ($certa->custo === null && $antiga->custo !== null) {
            $certa->update(['custo' => $antiga->custo]);
        }

        if ($antiga->vinculos()->exists()) {
            return;
        }

        $produtoAntigo = $antiga->produto;
        $antiga->delete();
        $this->resultado['juntadas']++;

        if ($produtoAntigo && !$produtoAntigo->variacoes()->exists()) {
            $produtoCerto = $certa->produto;

            if ($produtoCerto && !$produtoCerto->foto && $produtoAntigo->foto) {
                $produtoCerto->update(['foto' => $produtoAntigo->foto]);
            }
            if ($produtoCerto && (float) $produtoCerto->custo == 0 && (float) $produtoAntigo->custo > 0) {
                $produtoCerto->update(['custo' => $produtoAntigo->custo]);
            }

            $produtoAntigo->delete();
        }
    }

    private function baixarFoto(array $linha): void
    {
        $produtoId = $this->grupos[$linha['produto_externo']] ?? null;
        $produto = $produtoId ? CatalogoProduto::find($produtoId) : null;

        if (!$produto || $produto->foto || empty($linha['imagem']) || !str_starts_with($linha['imagem'], 'https://')) {
            return;
        }

        try {
            $resposta = Http::timeout(20)->get($linha['imagem']);
            $tipo = (string) $resposta->header('Content-Type');

            if (!$resposta->successful() || !str_starts_with($tipo, 'image/')) {
                return;
            }

            $extensao = match (true) {
                str_contains($tipo, 'png') => 'png',
                str_contains($tipo, 'webp') => 'webp',
                default => 'jpg',
            };
            $caminho = 'produtos/' . Str::uuid() . '.' . $extensao;

            Storage::disk('public')->put($caminho, $resposta->body());
            $produto->update(['foto' => $caminho]);
            $this->resultado['fotos']++;
        } catch (\Throwable $erro) {
            Log::warning('[Catálogo] Não consegui baixar a foto', ['produto' => $produto->id, 'erro' => $erro->getMessage()]);
        }
    }

    private function sku(array $linha): ?string
    {
        $sku = trim((string) ($linha['sku_vendedor'] ?? ''));

        return $sku === '' ? null : mb_substr($sku, 0, 80);
    }
}
