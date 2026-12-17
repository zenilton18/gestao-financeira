<?php

namespace App\Services\Vendas\Shopee;

use App\Services\Shopee\ShopeeApiService;

/**
 * Lê os anúncios da loja Shopee (somente leitura) e devolve uma linha por variação,
 * no formato do ImportadorCatalogo. sku_externo = ID da variação (model_id) ou do anúncio,
 * o mesmo usado nos pedidos.
 */
class LeitorCatalogoShopee
{
    public function __construct(private ShopeeApiService $api)
    {
    }

    public function paraConexao(\App\Models\ShopeeConnection $conexao): static
    {
        $copia = clone $this;
        $copia->api = $this->api->paraConexao($conexao);

        return $copia;
    }

    public function ler(): array
    {
        $linhas = [];

        foreach (array_chunk($this->idsDosAnuncios(), 50) as $lote) {
            $base = $this->api->get('/api/v2/product/get_item_base_info', ['item_id_list' => implode(',', $lote)]);

            foreach ($base['response']['item_list'] ?? [] as $anuncio) {
                $imagem = $anuncio['image']['image_url_list'][0] ?? null;
                $skuAnuncio = trim((string) ($anuncio['item_sku'] ?? '')) ?: null;

                if (empty($anuncio['has_model'])) {
                    $linhas[] = [
                        'produto_externo' => (string) $anuncio['item_id'],
                        'nome_produto' => (string) $anuncio['item_name'],
                        'sku_externo' => (string) $anuncio['item_id'],
                        'variacao' => $skuAnuncio ?: 'Padrão',
                        'sku_vendedor' => $skuAnuncio,
                        'imagem' => $imagem,
                    ];

                    continue;
                }

                $modelos = $this->api->get('/api/v2/product/get_model_list', ['item_id' => $anuncio['item_id']]);
                $opcoes = $modelos['response']['tier_variation'] ?? [];

                foreach ($modelos['response']['model'] ?? [] as $modelo) {
                    $nome = [];
                    foreach ($modelo['tier_index'] ?? [] as $nivel => $indice) {
                        $nome[] = $opcoes[$nivel]['option_list'][$indice]['option'] ?? null;
                    }

                    $sku = trim((string) ($modelo['model_sku'] ?? '')) ?: null;
                    $linhas[] = [
                        'produto_externo' => (string) $anuncio['item_id'],
                        'nome_produto' => (string) $anuncio['item_name'],
                        'sku_externo' => (string) $modelo['model_id'],
                        'variacao' => implode(', ', array_filter($nome)) ?: ($sku ?: 'Padrão'),
                        'sku_vendedor' => $sku,
                        'imagem' => $imagem,
                    ];
                }
            }
        }

        return $linhas;
    }

    private function idsDosAnuncios(): array
    {
        $ids = [];

        foreach (['NORMAL', 'UNLIST', 'BANNED'] as $status) {
            $offset = 0;

            do {
                $pagina = $this->api->get('/api/v2/product/get_item_list', [
                    'offset' => $offset,
                    'page_size' => 100,
                    'item_status' => $status,
                ]);

                foreach ($pagina['response']['item'] ?? [] as $item) {
                    $ids[] = $item['item_id'];
                }

                $offset = (int) ($pagina['response']['next_offset'] ?? 0);
                $temMais = (bool) ($pagina['response']['has_next_page'] ?? false);
            } while ($temMais);
        }

        return array_values(array_unique($ids));
    }
}
