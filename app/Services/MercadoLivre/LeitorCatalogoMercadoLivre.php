<?php

namespace App\Services\MercadoLivre;

use App\Models\MercadoLivreConnection;

/**
 * Lê os anúncios de uma conta do Mercado Livre pela API (somente leitura)
 * e devolve uma linha por variação, no formato usado por ImportadorCatalogo.
 *
 * O "sku_externo" é o mesmo usado nos pedidos: ID da variação, ou ID do anúncio
 * quando ele não tem variações.
 */
class LeitorCatalogoMercadoLivre
{
    /** Inclui encerrados: pedidos antigos podem ser de anúncios que já não estão ativos. */
    private const STATUS = ['active', 'paused', 'closed'];

    public function __construct(private MercadoLivreApiService $api)
    {
    }

    public function ler(MercadoLivreConnection $conexao): array
    {
        $linhas = [];

        foreach (array_chunk($this->idsDosAnuncios($conexao), 20) as $lote) {
            $respostas = $this->api->get($conexao, '/items', [
                'ids' => implode(',', $lote),
                'attributes' => 'id,title,variations,attributes,seller_custom_field,thumbnail',
            ]);

            foreach ($respostas as $resposta) {
                $anuncio = $resposta['body'] ?? null;

                if (!$anuncio || empty($anuncio['id'])) {
                    continue;
                }

                $imagem = str_replace('http://', 'https://', (string) ($anuncio['thumbnail'] ?? ''));
                $variacoes = $anuncio['variations'] ?? [];

                if ($variacoes === []) {
                    $sku = $this->sku($anuncio);
                    $linhas[] = [
                        'produto_externo' => $anuncio['id'],
                        'nome_produto' => $anuncio['title'],
                        'sku_externo' => (string) $anuncio['id'],
                        'variacao' => $sku ?: 'Padrão',
                        'sku_vendedor' => $sku,
                        'imagem' => $imagem ?: null,
                    ];

                    continue;
                }

                foreach ($variacoes as $variacao) {
                    $nome = implode(', ', array_filter(array_map(
                        fn ($atributo) => $atributo['value_name'] ?? null,
                        $variacao['attribute_combinations'] ?? []
                    )));

                    $linhas[] = [
                        'produto_externo' => $anuncio['id'],
                        'nome_produto' => $anuncio['title'],
                        'sku_externo' => (string) $variacao['id'],
                        'variacao' => $nome ?: ($this->sku($variacao) ?: 'Padrão'),
                        'sku_vendedor' => $this->sku($variacao),
                        'imagem' => $imagem ?: null,
                    ];
                }
            }
        }

        return $linhas;
    }

    private function idsDosAnuncios(MercadoLivreConnection $conexao): array
    {
        $ids = [];

        foreach (self::STATUS as $status) {
            $offset = 0;

            do {
                $pagina = $this->api->get($conexao, "/users/{$conexao->mercadolivre_user_id}/items/search", [
                    'status' => $status,
                    'limit' => 50,
                    'offset' => $offset,
                ]);
                $ids = array_merge($ids, $pagina['results'] ?? []);
                $offset += 50;
            } while ($offset < (int) data_get($pagina, 'paging.total', 0));
        }

        return array_values(array_unique($ids));
    }

    /** SKU do vendedor: atributo SELLER_SKU ou o campo antigo seller_custom_field. */
    private function sku(array $objeto): ?string
    {
        foreach ($objeto['attributes'] ?? [] as $atributo) {
            if (($atributo['id'] ?? '') === 'SELLER_SKU' && !empty($atributo['value_name'])) {
                return trim($atributo['value_name']);
            }
        }

        $campo = trim((string) ($objeto['seller_custom_field'] ?? ''));

        return $campo === '' ? null : $campo;
    }
}
