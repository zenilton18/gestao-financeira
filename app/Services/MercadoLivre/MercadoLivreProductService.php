<?php

namespace App\Services\MercadoLivre;

use App\Models\MercadoLivreConnection;
use App\Models\Product;
use App\Models\ProductVariation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class MercadoLivreProductService
{
    public function __construct(
        protected MercadoLivreApiService $api
    ) {
    }

    /**
     * Consulta um produto/anúncio específico no Mercado Livre.
     */
    public function getProduto(
        MercadoLivreConnection $connection,
        string $itemId
    ): array {
        return $this->api->get(
            $connection,
            "/items/{$itemId}"
        );
    }

    /**
     * Busca os IDs dos anúncios do usuário.
     */
    public function getProdutos(
        MercadoLivreConnection $connection
    ): array {
        $userId = $connection->mercadolivre_user_id;

        $endpoint = "/users/{$userId}/items/search?search_type=scan";

        return $this->api->get(
            $connection,
            $endpoint
        );
    }

    /**
     * Sincroniza todos os produtos do Mercado Livre.
     */
    public function sincronizarProdutos(
        MercadoLivreConnection $connection
    ): array {
        $resultado = [
            'processados' => 0,
            'criados' => 0,
            'atualizados' => 0,
            'erros' => 0,
            'detalhes_erros' => [],
        ];

        $lista = $this->getProdutos($connection);

        $itemIds = $lista['results'] ?? [];

        foreach ($itemIds as $itemId) {

            try {

                $produtoMl = $this->getProduto(
                    $connection,
                    $itemId
                );

                if (empty($produtoMl)) {
                    continue;
                }

                /*
                 * Procura pelo ID do Mercado Livre.
                 *
                 * Nunca usar shopee_item_id aqui.
                 */
                $existia = Product::where(
                    'mercadolivre_item_id',
                    $itemId
                )->exists();

                $this->salvarProduto(
                    $connection,
                    $produtoMl
                );

                $resultado['processados']++;

                if ($existia) {
                    $resultado['atualizados']++;
                } else {
                    $resultado['criados']++;
                }

            } catch (\Throwable $e) {

                $resultado['erros']++;

                $resultado['detalhes_erros'][] = [
                    'item_id' => $itemId,
                    'erro' => $e->getMessage(),
                ];

                Log::error(
                    'Erro ao sincronizar produto do Mercado Livre.',
                    [
                        'item_id' => $itemId,
                        'erro' => $e->getMessage(),
                        'arquivo' => $e->getFile(),
                        'linha' => $e->getLine(),
                    ]
                );
            }
        }

        return $resultado;
    }

    /**
     * Salva um produto do Mercado Livre.
     */
    protected function salvarProduto(
        MercadoLivreConnection $connection,
        array $produtoMl
    ): Product {
        return DB::transaction(function () use (
            $connection,
            $produtoMl
        ) {

            /*
             * ID do anúncio no Mercado Livre.
             *
             * Exemplo:
             * MLB6868544930
             */
            $itemId = data_get(
                $produtoMl,
                'id'
            );

            if (!$itemId) {
                throw new RuntimeException(
                    'Produto do Mercado Livre sem ID.'
                );
            }

            /*
             * SKU principal do anúncio.
             */
            $sku = data_get(
                $produtoMl,
                'seller_custom_field'
            );

            /*
             * Nome do produto.
             */
            $nome = data_get(
                $produtoMl,
                'title',
                'Produto Mercado Livre'
            );

            /*
             * Imagem principal.
             */
            $imagem = data_get(
                $produtoMl,
                'thumbnail'
            );

            /*
             * Status do anúncio.
             */
            $status = data_get(
                $produtoMl,
                'status'
            );

            /*
             * Preço principal.
             */
            $preco = (float) data_get(
                $produtoMl,
                'price',
                0
            );

            /*
             * Estoque do anúncio.
             */
            $estoque = (int) data_get(
                $produtoMl,
                'available_quantity',
                0
            );

            /*
             * Variações.
             */
            $variacoesMl = data_get(
                $produtoMl,
                'variations',
                []
            );

            $possuiVariacao = !empty($variacoesMl);

            /*
             * Procura pelo ID do anúncio do Mercado Livre.
             */
            $produto = Product::where(
                'mercadolivre_item_id',
                $itemId
            )->first();

            /*
             * Se não existe, cria.
             */
            if (!$produto) {

                $produto = new Product();

                /*
                 * Custo é interno do sistema.
                 */
                $produto->preco_custo = 0;
            }

            /*
             * IMPORTANTE:
             * Identifica este produto como Mercado Livre.
             */
            $produto->marketplace = 'mercadolivre';

            /*
             * Conta do Mercado Livre.
             */
            $produto->shop_id = $connection->mercadolivre_user_id;

            /*
             * ID do anúncio do Mercado Livre.
             */
            $produto->mercadolivre_item_id = $itemId;

            /*
             * Dados principais.
             */
            $produto->nome = $nome;

            $produto->sku = $sku;

            $produto->imagem = $imagem;

            $produto->status = $status;

            $produto->possui_variacao = $possuiVariacao;

            $produto->preco_venda = $preco;

            /*
             * Produto sem variação.
             */
            if (!$possuiVariacao) {

                $produto->estoque_total = $estoque;
            }

            $produto->save();

            /*
             * Remove as variações antigas quando o anúncio
             * atualmente não possui variações.
             */
            if (!$possuiVariacao) {

                ProductVariation::where(
                    'product_id',
                    $produto->id
                )->delete();
            }

            /*
             * Produto com variações.
             */
            if ($possuiVariacao) {

                $estoqueTotal = 0;

                foreach ($variacoesMl as $variacaoMl) {

                    /*
                     * ID da variação no Mercado Livre.
                     */
                    $variationId = data_get(
                        $variacaoMl,
                        'id'
                    );

                    if (!$variationId) {
                        continue;
                    }

                    /*
                     * SKU da variação.
                     */
                    $variationSku = data_get(
                        $variacaoMl,
                        'seller_custom_field'
                    );

                    /*
                     * Preço da variação.
                     */
                    $variationPrice = (float) data_get(
                        $variacaoMl,
                        'price',
                        $preco
                    );

                    /*
                     * Estoque da variação.
                     */
                    $variationStock = (int) data_get(
                        $variacaoMl,
                        'available_quantity',
                        0
                    );

                    /*
                     * Nome da variação.
                     */
                    $variationName = $this->getVariationName(
                        $variacaoMl
                    );

                    /*
                     * Procura pela variação do Mercado Livre.
                     */
                    $variation = ProductVariation::where(
                        'mercadolivre_variation_id',
                        $variationId
                    )->first();

                    /*
                     * Se não existe, cria.
                     */
                    if (!$variation) {

                        $variation = new ProductVariation();

                        /*
                         * Custo é interno.
                         */
                        $variation->custo = 0;
                    }

                    /*
                     * Produto ao qual pertence.
                     */
                    $variation->product_id = $produto->id;

                    /*
                     * ID da variação do Mercado Livre.
                     */
                    $variation->mercadolivre_variation_id = $variationId;

                    /*
                     * Dados da variação.
                     */
                    $variation->nome = $variationName;

                    $variation->sku = $variationSku;

                    $variation->preco = $variationPrice;

                    $variation->estoque = $variationStock;

                    $variation->save();

                    /*
                     * Soma o estoque das variações.
                     */
                    $estoqueTotal += $variationStock;
                }

                /*
                 * Atualiza o estoque total.
                 */
                $produto->estoque_total = $estoqueTotal;

                $produto->save();
            }

            return $produto;
        });
    }

    /**
     * Monta o nome da variação.
     */
    protected function getVariationName(
        array $variation
    ): string {

        $attributes = data_get(
            $variation,
            'attribute_combinations',
            []
        );

        if (empty($attributes)) {
            return 'Variação';
        }

        $nomes = [];

        foreach ($attributes as $attribute) {

            $name = data_get(
                $attribute,
                'name'
            );

            $value = data_get(
                $attribute,
                'value_name'
            );

            if ($name && $value) {

                $nomes[] = "{$name}: {$value}";
            }
        }

        return !empty($nomes)
            ? implode(' / ', $nomes)
            : 'Variação';
    }

    /**
     * Localiza a conexão ativa do Mercado Livre.
     */
    public function getConnection(
        int $userId
    ): MercadoLivreConnection {

        $connection = MercadoLivreConnection::where(
            'user_id',
            $userId
        )
            ->where('active', true)
            ->latest()
            ->first();

        if (!$connection) {

            throw new RuntimeException(
                'Nenhuma conta do Mercado Livre conectada.'
            );
        }

        return $connection;
    }

    /**
     * Consulta os dados do usuário autenticado.
     */
    public function getUsuario(
        MercadoLivreConnection $connection
    ): array {
        return $this->api->get(
            $connection,
            '/users/me'
        );
    }
}