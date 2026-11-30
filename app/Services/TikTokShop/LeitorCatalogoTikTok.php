<?php

namespace App\Services\TikTokShop;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Lê a planilha de produtos do Seller Center
 * (Produtos → Ações em massa → Editar produtos → modelo "Todas as informações").
 * O TikTok entrega um .zip com um .xlsx por categoria; aceita o .zip ou os .xlsx.
 *
 * Devolve uma linha por variação, no formato usado por ImportadorCatalogo.
 */
class LeitorCatalogoTikTok
{
    /**
     * @param string[] $caminhos arquivos .zip ou .xlsx
     * @return array<int, array{produto_externo: string, nome_produto: string, sku_externo: string, variacao: ?string, sku_vendedor: ?string, imagem: ?string}>
     */
    public function ler(array $caminhos): array
    {
        $pastaTemporaria = storage_path('app/importacoes/catalogo-' . Str::uuid());
        $planilhas = [];

        try {
            foreach ($caminhos as $caminho) {
                if (strtolower(pathinfo($caminho, PATHINFO_EXTENSION)) === 'zip') {
                    $planilhas = array_merge($planilhas, $this->extrairZip($caminho, $pastaTemporaria));
                } else {
                    $planilhas[] = $caminho;
                }
            }

            $linhas = [];
            foreach ($planilhas as $planilha) {
                $linhas = array_merge($linhas, $this->lerPlanilha($planilha));
            }
        } finally {
            File::deleteDirectory($pastaTemporaria);
        }

        if ($linhas === []) {
            throw new \RuntimeException('Nenhum produto encontrado. Use o modelo "Todas as informações" do Editar produtos em massa.');
        }

        return $linhas;
    }

    /** Extrai só os .xlsx do zip, sem subpastas (evita caminhos maliciosos). */
    private function extrairZip(string $caminho, string $destino): array
    {
        $zip = new \ZipArchive();
        if ($zip->open($caminho) !== true) {
            throw new \RuntimeException('Não consegui abrir o arquivo .zip.');
        }

        File::ensureDirectoryExists($destino);
        $arquivos = [];

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $nome = basename($zip->getNameIndex($i));
            if (!str_ends_with(strtolower($nome), '.xlsx')) {
                continue;
            }
            $saida = $destino . DIRECTORY_SEPARATOR . $i . '-' . preg_replace('/[^A-Za-z0-9._-]/', '_', $nome);
            file_put_contents($saida, $zip->getFromIndex($i));
            $arquivos[] = $saida;
        }

        $zip->close();

        return $arquivos;
    }

    private function lerPlanilha(string $caminho): array
    {
        $livro = IOFactory::load($caminho);
        $aba = $livro->getSheetByName('Template') ?? $livro->getActiveSheet();
        $linhas = $aba->toArray(null, false, false);

        // 1ª linha = nomes técnicos das colunas (product_id, sku_id, seller_sku...)
        $colunas = array_flip(array_map(fn ($c) => trim((string) $c), $linhas[0] ?? []));

        foreach (['product_id', 'product_name', 'sku_id', 'seller_sku'] as $obrigatoria) {
            if (!isset($colunas[$obrigatoria])) {
                throw new \RuntimeException("A planilha não tem a coluna \"{$obrigatoria}\". Gere o modelo \"Todas as informações\".");
            }
        }

        $valor = fn (array $linha, string $coluna) => isset($colunas[$coluna])
            ? (trim((string) ($linha[$colunas[$coluna]] ?? '')) ?: null)
            : null;

        $resultado = [];

        foreach ($linhas as $linha) {
            $skuExterno = $valor($linha, 'sku_id');

            // linhas de cabeçalho/instrução não têm ID numérico
            if (!$skuExterno || !ctype_digit($skuExterno)) {
                continue;
            }

            $resultado[] = [
                'produto_externo' => (string) $valor($linha, 'product_id'),
                'nome_produto' => (string) $valor($linha, 'product_name'),
                'sku_externo' => $skuExterno,
                'variacao' => $valor($linha, 'variation_value'),
                'sku_vendedor' => $valor($linha, 'seller_sku'),
                'imagem' => $valor($linha, 'main_image'),
            ];
        }

        return $resultado;
    }
}
