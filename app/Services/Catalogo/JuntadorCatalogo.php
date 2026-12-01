<?php

namespace App\Services\Catalogo;

use App\Models\CatalogoProduto;
use App\Models\CatalogoVariacao;
use Illuminate\Support\Facades\DB;

/**
 * Junta produtos/variações repetidos do catálogo (ex.: o mesmo produto vindo
 * do TikTok e do Mercado Livre com SKUs diferentes). Nada muda nos marketplaces:
 * só os vínculos (conta + ID do anúncio) passam para o produto que fica.
 */
class JuntadorCatalogo
{
    public function __construct(private CalculadoraLucro $calculadora)
    {
    }

    /**
     * @param array<int, int|null> $mapa  id da variação de origem => id da variação de destino
     *                                    (null = a variação é movida para o produto de destino como nova)
     * @return array{juntadas: int, movidas: int, pedidos_recalculados: int}
     */
    public function juntarProduto(CatalogoProduto $origem, CatalogoProduto $destino, array $mapa): array
    {
        if ($origem->is($destino)) {
            throw new \InvalidArgumentException('Escolha um produto diferente para juntar.');
        }

        $resultado = ['juntadas' => 0, 'movidas' => 0, 'pedidos_recalculados' => 0];

        DB::transaction(function () use ($origem, $destino, $mapa, &$resultado) {
            foreach ($origem->variacoes()->get() as $variacao) {
                $alvo = isset($mapa[$variacao->id]) && $mapa[$variacao->id]
                    ? $destino->variacoes()->whereKey($mapa[$variacao->id])->first()
                    : null;

                if ($alvo) {
                    $this->juntarVariacao($variacao, $alvo);
                    $resultado['juntadas']++;
                } else {
                    $variacao->update(['catalogo_produto_id' => $destino->id]);
                    $resultado['movidas']++;
                }
            }

            if (!$destino->foto && $origem->foto) {
                $destino->update(['foto' => $origem->foto]);
            }
            if ((float) $destino->custo == 0 && (float) $origem->custo > 0) {
                $destino->update(['custo' => $origem->custo]);
            }

            $origem->delete();
        });

        // pedidos que estavam sem custo podem ganhar custo com a junção (os que já têm custo não mudam)
        [$resultado['pedidos_recalculados']] = $this->calculadora->recalcularSemCusto();

        return $resultado;
    }

    /** Passa os vínculos da variação repetida para a que fica e apaga a repetida. */
    public function juntarVariacao(CatalogoVariacao $repetida, CatalogoVariacao $fica): void
    {
        $repetida->vinculos()->update(['catalogo_variacao_id' => $fica->id]);

        $custo = $fica->custo ?? $repetida->custo;
        $sku = $fica->sku ?? $repetida->sku;

        $repetida->delete();

        $fica->update(['custo' => $custo, 'sku' => $sku]);
    }

    /**
     * Sugere, para cada variação da origem, a variação do destino que parece ser a mesma:
     * mesmo SKU, mesmo nome, mesmos números (ex.: "30cm 20uni" = "30 centímetros , 20 unidades")
     * ou, se os dois têm uma variação só, uma com a outra.
     *
     * @return array<int, int|null>
     */
    public function sugerirPares(CatalogoProduto $origem, CatalogoProduto $destino): array
    {
        $doDestino = $destino->variacoes()->get();
        $daOrigem = $origem->variacoes()->get();
        $pares = [];

        foreach ($daOrigem as $variacao) {
            $par = $doDestino->first(fn ($v) => $variacao->sku && $v->sku && $this->texto($v->sku) === $this->texto($variacao->sku))
                ?? $doDestino->first(fn ($v) => $this->texto($v->nome) === $this->texto($variacao->nome))
                ?? $doDestino->first(fn ($v) => $this->numeros($v) !== '' && $this->numeros($v) === $this->numeros($variacao));

            $pares[$variacao->id] = $par?->id;
        }

        if ($daOrigem->count() === 1 && $doDestino->count() === 1 && !$pares[$daOrigem->first()->id]) {
            $pares[$daOrigem->first()->id] = $doDestino->first()->id;
        }

        return $pares;
    }

    private function texto(?string $valor): string
    {
        return preg_replace('/[^a-z0-9]/', '', mb_strtolower(\Illuminate\Support\Str::ascii((string) $valor)));
    }

    /** Números do nome/SKU em ordem (ex.: "30cm 20uni" e "20 unidades, 30 cm" → "20-30"). */
    private function numeros(CatalogoVariacao $variacao): string
    {
        preg_match_all('/\d+/', $variacao->nome . ' ' . $variacao->sku, $encontrados);
        $numeros = array_unique(array_map('intval', $encontrados[0]));
        sort($numeros);

        return implode('-', $numeros);
    }
}
