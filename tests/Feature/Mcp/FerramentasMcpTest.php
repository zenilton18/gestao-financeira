<?php

namespace Tests\Feature\Mcp;

use App\Mcp\Servers\GestaoFinanceiraServer;
use App\Mcp\Tools\ContasAPagar;
use App\Mcp\Tools\DividasResumo;
use App\Mcp\Tools\ListarLojas;
use App\Mcp\Tools\PedidosPendentes;
use App\Mcp\Tools\ResumoDoDia;
use App\Mcp\Tools\VendasPeriodo;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Testes das ferramentas do servidor MCP. Rodam no SQLite em memória (ver tests/TestCase.php),
 * criando só as tabelas usadas, com dados conhecidos.
 */
class FerramentasMcpTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-17 10:00:00', 'America/Sao_Paulo'));
        $this->criarTabelas();
        $this->popular();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_resumo_do_dia_soma_por_marketplace_e_compara_com_semana_anterior(): void
    {
        GestaoFinanceiraServer::tool(ResumoDoDia::class, ['data' => '2026-12-17'])
            ->assertOk()
            ->assertSee([
                'quinta-feira, 17/12/2026',
                'Shopee: 2 pedido(s), faturamento R$ 100,00, lucro das vendas (já sem taxas, frete e custo do produto, antes dos anúncios) R$ 30,00, ticket médio R$ 50,00, anúncios R$ 10,00, lucro real (depois dos anúncios) R$ 20,00.',
                'Mercado Livre: 1 pedido(s), faturamento R$ 80,00, lucro das vendas (já sem taxas, frete e custo do produto, antes dos anúncios) R$ 25,00',
                'TikTok Shop: sem vendas.',
                'TOTAL: 3 pedido(s), faturamento R$ 180,00, lucro das vendas (já sem taxas, frete e custo do produto, antes dos anúncios) R$ 55,00, ticket médio R$ 60,00, anúncios R$ 15,00, lucro real (depois dos anúncios) R$ 40,00.',
                'antes: 1 pedido(s), R$ 40,00',
                'Conta do lucro real (TOTAL): lucro das vendas R$ 55,00 − anúncios R$ 15,00 = R$ 40,00.',
                'a última venda importada é de 10/12/2026',
            ]);
    }

    public function test_resumo_do_dia_usa_hoje_quando_nao_informa_data(): void
    {
        GestaoFinanceiraServer::tool(ResumoDoDia::class)->assertOk()->assertSee('17/12/2026');
    }

    public function test_resumo_do_dia_recusa_data_invalida(): void
    {
        GestaoFinanceiraServer::tool(ResumoDoDia::class, ['data' => '17/12/2026'])->assertHasErrors();
    }

    public function test_vendas_periodo_traz_totais_e_produtos_mais_vendidos(): void
    {
        GestaoFinanceiraServer::tool(VendasPeriodo::class, ['data_inicio' => '2026-12-10', 'data_fim' => '2026-12-17'])
            ->assertOk()
            ->assertSee([
                'Vendas de todas as lojas de 10/12/2026 a 17/12/2026',
                'TikTok Shop: 1 pedido(s), faturamento R$ 40,00',
                'TOTAL: 4 pedido(s), faturamento R$ 220,00',
                '1. Chicote 30cm — Kit 20: 3 unidade(s), R$ 140,00 (Shopee, Mercado Livre)',
            ]);
    }

    public function test_vendas_periodo_valida_as_datas(): void
    {
        GestaoFinanceiraServer::tool(VendasPeriodo::class, ['data_inicio' => '2026-12-17', 'data_fim' => '2026-12-01'])->assertHasErrors();
    }

    public function test_contas_a_pagar_separa_vencidas_e_proximas(): void
    {
        GestaoFinanceiraServer::tool(ContasAPagar::class, ['dias' => 7])
            ->assertOk()
            ->assertSee([
                'VENCIDAS: 1 conta(s), total R$ 200,00',
                'Aluguel: R$ 200,00, venceu em 10/12/2026 (7 dia(s) de atraso)',
                'VENCEM ATÉ 24/12/2026: 1 conta(s), total R$ 50,00',
                'Internet: R$ 50,00, vence em 20/12/2026',
                '2 lançamento(s) de dívidas',
            ])
            ->assertDontSee(['Conta paga', 'Conta excluída', 'Muito longe', 'Parcela Flavio']);
    }

    public function test_dividas_resumo_mostra_saldo_e_parcelas(): void
    {
        GestaoFinanceiraServer::tool(DividasResumo::class)
            ->assertOk()
            ->assertSee([
                'Dívidas: 1 com saldo, saldo total R$ 850,00.',
                'Flavio (Dívida total): saldo R$ 850,00 de R$ 1.000,00 (15% pago)',
                '2 parcela(s) agendada(s) somando R$ 100,00',
                'último pagamento R$ 50,00 em 20/11/2026',
                'próxima: R$ 50,00 em 20/12/2026',
                'Andre',
                'quitada',
            ]);
    }

    public function test_pedidos_pendentes_lista_a_enviar_e_problemas(): void
    {
        GestaoFinanceiraServer::tool(PedidosPendentes::class)
            ->assertOk()
            ->assertSee([
                'Shopee: 1 a enviar (1 com prazo vencido), 1 com problema.',
                'PROBLEMA pedido SHP-RET: devolução em andamento',
                'pedido SHP-ENV: pronto para enviar',
                '(ATRASADO)',
                'Mercado Livre: 1 a enviar, 1 com problema.',
                'pode estar desatualizado',
                'PROBLEMA pedido ML-NF (Zenilton): falta emitir a nota fiscal',
                'pedido ML-ETQ (Zenilton): etiqueta impressa, falta despachar',
            ])
            ->assertDontSee(['SHP-OK', 'ML-ENTREGUE', 'ML-ANTIGO']);
    }

    public function test_filtro_por_loja_e_quebra_por_loja(): void
    {
        $this->segundaLoja();

        GestaoFinanceiraServer::tool(ResumoDoDia::class, ['data' => '2026-12-17'])
            ->assertOk()
            ->assertSee([
                'Shopee: 3 pedido(s), faturamento R$ 120,00',
                '· loja Bianca: 1 pedido(s), faturamento R$ 20,00, lucro das vendas R$ 6,00, anúncios R$ 4,00, lucro real R$ 2,00.',
                '· loja Zenilton: 2 pedido(s), faturamento R$ 100,00, lucro das vendas R$ 30,00',
            ]);

        GestaoFinanceiraServer::tool(ResumoDoDia::class, ['data' => '2026-12-17', 'loja' => 'BIANCA'])
            ->assertOk()
            ->assertSee([
                'Resumo da loja Bianca',
                'Shopee: 1 pedido(s), faturamento R$ 20,00, lucro das vendas (já sem taxas, frete e custo do produto, antes dos anúncios) R$ 6,00, ticket médio R$ 20,00, anúncios R$ 4,00, lucro real (depois dos anúncios) R$ 2,00.',
                'Mercado Livre: sem vendas.',
            ]);

        GestaoFinanceiraServer::tool(VendasPeriodo::class, ['data_inicio' => '2026-12-01', 'data_fim' => '2026-12-17', 'loja' => 'loja do zenilton'])
            ->assertOk()
            ->assertSee(['Vendas da loja Zenilton', 'TOTAL: 5 pedido(s), faturamento R$ 260,00'])
            ->assertDontSee('Bianca');

        GestaoFinanceiraServer::tool(ResumoDoDia::class, ['loja' => 'Fulano'])->assertHasErrors(['Loja não encontrada']);
    }

    public function test_listar_lojas_e_pendentes_de_uma_loja(): void
    {
        $this->segundaLoja();

        GestaoFinanceiraServer::tool(ListarLojas::class)
            ->assertOk()
            ->assertSee([
                'Lojas cadastradas: 2.',
                'Loja Bianca:',
                'Loja Zenilton:',
                '- Shopee: 3 pedido(s) nos últimos 90 dias, última venda em 17/12/2026',
                '- Mercado Livre (conectada por API): 1 pedido(s)',
            ]);

        GestaoFinanceiraServer::tool(PedidosPendentes::class, ['loja' => 'bianca'])
            ->assertOk()
            ->assertSee(['Pedidos pendentes da loja Bianca', 'Mercado Livre: 1 a enviar, 0 com problema.', 'pedido ML-BIA (Bianca)', 'Shopee: 0 a enviar'])
            ->assertDontSee(['ML-ETQ', 'ML-NF']);
    }

    public function test_todas_as_ferramentas_sao_somente_leitura(): void
    {
        GestaoFinanceiraServer::tools()->assertRegistered([
            ResumoDoDia::class, VendasPeriodo::class, ContasAPagar::class, DividasResumo::class, PedidosPendentes::class, ListarLojas::class,
        ]);

        foreach ((new \ReflectionClass(GestaoFinanceiraServer::class))->getDefaultProperties()['tools'] as $classe) {
            $this->assertNotEmpty((new \ReflectionClass($classe))->getAttributes(\Laravel\Mcp\Server\Tools\Annotations\IsReadOnly::class), "{$classe} precisa ser somente leitura");
        }
    }

    public function test_endpoint_mcp_exige_login(): void
    {
        $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'], ['Accept' => 'application/json, text/event-stream'])
            ->assertUnauthorized()
            ->assertHeader('WWW-Authenticate');
    }

    public function test_descoberta_oauth_publica(): void
    {
        $this->getJson('/.well-known/oauth-authorization-server')
            ->assertOk()
            ->assertJsonPath('code_challenge_methods_supported', ['S256'])
            ->assertJsonPath('scopes_supported', ['mcp:use']);

        $this->getJson('/.well-known/oauth-protected-resource/mcp')->assertOk();
    }

    public function test_registro_de_cliente_so_aceita_retorno_do_claude(): void
    {
        $this->postJson('/oauth/register', ['client_name' => 'Intruso', 'redirect_uris' => ['https://site-malicioso.com/callback']])
            ->assertStatus(400)
            ->assertJsonPath('error', 'invalid_redirect_uri');
    }

    // ------------------------------------------------------------------ dados

    private function criarTabelas(): void
    {
        Schema::create('lojas', function (Blueprint $t) {
            $t->id(); $t->string('marketplace'); $t->string('nome'); $t->string('externo_id')->nullable(); $t->string('shopee_shop_id')->nullable(); $t->timestamps();
        });
        Schema::create('pedidos_marketplace', function (Blueprint $t) {
            $t->id(); $t->string('marketplace'); $t->unsignedBigInteger('loja_id')->nullable(); $t->string('status')->default('a_liberar');
            $t->string('identificador_pedido'); $t->date('data_pedido')->nullable(); $t->date('data_liquidacao')->nullable(); $t->integer('quantidade')->default(1);
            $t->decimal('valor_bruto', 12, 2)->default(0); $t->decimal('valor_venda', 12, 2)->default(0); $t->decimal('valor_liquidar', 12, 2)->default(0);
            $t->decimal('custo_total', 12, 2)->nullable(); $t->decimal('lucro', 12, 2)->nullable(); $t->text('produtos')->nullable(); $t->longText('pedido_completo')->nullable(); $t->timestamps();
        });
        Schema::create('custos_ads', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('loja_id')->nullable(); $t->string('marketplace')->nullable(); $t->date('data'); $t->decimal('valor', 12, 2); $t->string('descricao')->nullable(); $t->string('origem')->default('manual'); $t->timestamps();
        });
        Schema::create('catalogo_produtos', function (Blueprint $t) {
            $t->id(); $t->string('nome'); $t->string('foto')->nullable(); $t->string('sku')->nullable(); $t->decimal('custo', 12, 2)->default(0); $t->boolean('ativo')->default(true); $t->timestamps();
        });
        Schema::create('catalogo_variacoes', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('catalogo_produto_id'); $t->string('nome'); $t->string('sku')->nullable(); $t->decimal('custo', 12, 2)->nullable(); $t->boolean('ativo')->default(true); $t->timestamps();
        });
        Schema::create('catalogo_vinculos', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('loja_id'); $t->string('marketplace')->nullable(); $t->string('sku_marketplace'); $t->unsignedBigInteger('catalogo_variacao_id'); $t->timestamps();
        });
        Schema::create('dividas', function (Blueprint $t) {
            $t->id(); $t->string('nome'); $t->text('descricao')->nullable(); $t->decimal('valor_original', 12, 2)->nullable(); $t->date('data_inicio'); $t->date('data_vencimento')->nullable(); $t->string('status')->default('aberta'); $t->timestamps();
        });
        Schema::create('contas', function (Blueprint $t) {
            $t->id(); $t->string('tipo'); $t->string('descricao'); $t->decimal('valor', 12, 2); $t->date('data_vencimento'); $t->string('status');
            $t->integer('numero_parcela')->default(1); $t->integer('total_parcelas')->default(1); $t->char('grupo_id', 36)->nullable(); $t->string('divida_id')->nullable();
            $t->string('tipo_lancamento')->nullable(); $t->timestamps(); $t->date('data_pagamento')->nullable(); $t->string('centro_custo')->nullable(); $t->string('produto_id')->nullable(); $t->integer('quantidade')->default(1);
        });
        Schema::create('mercado_livre_connections', function (Blueprint $t) {
            $t->id(); $t->string('mercadolivre_user_id')->nullable(); $t->text('access_token')->nullable(); $t->timestamp('expires_at')->nullable(); $t->boolean('active')->default(true); $t->timestamps();
        });
        Schema::create('pedidos', function (Blueprint $t) {
            $t->id(); $t->string('origem'); $t->string('pedido_externo')->nullable(); $t->string('mercadolivre_user_id')->nullable(); $t->string('status')->default('novo');
            $t->string('status_marketplace')->nullable(); $t->string('nome_cliente')->nullable(); $t->decimal('valor_total', 12, 2)->default(0);
            $t->longText('dados_marketplace')->nullable(); $t->timestamp('data_pedido')->nullable(); $t->timestamps();
        });
    }

    private function segundaLoja(): void
    {
        DB::table('lojas')->insert(['id' => 2, 'marketplace' => 'tiktok', 'nome' => 'Bianca', 'externo_id' => '3786711711']);
        DB::table('pedidos_marketplace')->insert([
            'marketplace' => 'shopee', 'loja_id' => 2, 'identificador_pedido' => 'B1', 'data_pedido' => '2026-12-17', 'quantidade' => 1,
            'valor_bruto' => 20, 'valor_venda' => 20, 'valor_liquidar' => 14, 'custo_total' => 8, 'lucro' => 6, 'pedido_completo' => '[]',
        ]);
        DB::table('custos_ads')->insert(['loja_id' => 2, 'marketplace' => 'shopee', 'data' => '2026-12-17', 'valor' => 4, 'origem' => 'api']);
        DB::table('custos_ads')->where('loja_id', null)->update(['loja_id' => 3]);
        DB::table('pedidos')->insert([
            'origem' => 'mercadolivre', 'pedido_externo' => 'ML-BIA', 'mercadolivre_user_id' => '3786711711', 'status_marketplace' => 'paid', 'valor_total' => 40,
            'data_pedido' => now()->subDay(), 'dados_marketplace' => json_encode(['shipment' => ['status' => 'ready_to_ship', 'substatus' => 'printed']]),
        ]);
    }

    private function popular(): void
    {
        DB::table('lojas')->insert(['id' => 3, 'marketplace' => 'tiktok', 'nome' => 'Zenilton', 'externo_id' => '3392312651']);

        DB::table('catalogo_produtos')->insert(['id' => 1, 'nome' => 'Chicote 30cm', 'custo' => 5]);
        DB::table('catalogo_variacoes')->insert(['id' => 1, 'catalogo_produto_id' => 1, 'nome' => 'Kit 20', 'custo' => 5]);
        DB::table('catalogo_vinculos')->insert([
            ['loja_id' => 3, 'marketplace' => 'shopee', 'sku_marketplace' => 'SKU-SH', 'catalogo_variacao_id' => 1],
            ['loja_id' => 3, 'marketplace' => 'mercadolivre', 'sku_marketplace' => 'SKU-ML', 'catalogo_variacao_id' => 1],
        ]);

        $pedido = fn ($mp, $id, $data, $venda, $lucro, $sku = null, $qtd = 1) => [
            'marketplace' => $mp, 'loja_id' => 3, 'identificador_pedido' => $id, 'data_pedido' => $data, 'quantidade' => $qtd,
            'valor_bruto' => $venda, 'valor_venda' => $venda, 'valor_liquidar' => $venda * 0.7, 'custo_total' => $lucro === null ? null : 5, 'lucro' => $lucro,
            'pedido_completo' => json_encode([['sku_id' => $sku ?? 'OUTRO', 'produto' => 'Isca X', 'variacao' => '', 'quantidade' => $qtd, 'venda_liquida' => $venda]]),
        ];
        DB::table('pedidos_marketplace')->insert([
            $pedido('shopee', 'S1', '2026-12-17', 60, 20, 'SKU-SH', 2),
            $pedido('shopee', 'S2', '2026-12-17', 40, 10),
            $pedido('mercadolivre', 'M1', '2026-12-17', 80, 25, 'SKU-ML', 1),
            $pedido('shopee', 'S0', '2026-12-09', 40, 12),  // fora do período e do dia comparado
            $pedido('tiktok', 'T1', '2026-12-10', 40, 15),
        ]);

        DB::table('custos_ads')->insert([
            ['marketplace' => 'shopee', 'data' => '2026-12-17', 'valor' => 10, 'origem' => 'api'],
            ['marketplace' => 'mercadolivre', 'data' => '2026-12-17', 'valor' => 5, 'origem' => 'api'],
        ]);

        DB::table('dividas')->insert([
            ['id' => 16, 'nome' => 'Flavio', 'descricao' => 'Dívida total', 'valor_original' => 1000, 'data_inicio' => '2026-10-07', 'status' => 'aberta'],
            ['id' => 15, 'nome' => 'Andre', 'descricao' => null, 'valor_original' => 300, 'data_inicio' => '2026-10-07', 'status' => 'quitada'],
        ]);

        $conta = fn ($descricao, $valor, $vencimento, $status = 'pendente', $tipo = 'pagar', $extra = []) => $extra + [
            'tipo' => $tipo, 'descricao' => $descricao, 'valor' => $valor, 'data_vencimento' => $vencimento, 'status' => $status,
            'numero_parcela' => 1, 'total_parcelas' => 1, 'divida_id' => null, 'tipo_lancamento' => null, 'centro_custo' => null,
        ];
        DB::table('contas')->insert([
            $conta('Aluguel', 200, '2026-12-10'),
            $conta('Internet', 50, '2026-12-20'),
            $conta('Parcela Flavio', 50, '2026-12-20', 'pendente', 'pagar', ['numero_parcela' => 2, 'total_parcelas' => 5, 'divida_id' => '16', 'tipo_lancamento' => 'abatimento']),
            $conta('Parcela Flavio', 50, '2027-01-20', 'pendente', 'pagar', ['numero_parcela' => 3, 'total_parcelas' => 5, 'divida_id' => '16', 'tipo_lancamento' => 'abatimento']),
            $conta('Pagamento Flavio', 50, '2026-11-20', 'pago', 'pagar', ['divida_id' => '16', 'tipo_lancamento' => 'abatimento']),
            $conta('Juros Flavio', 0, '2026-11-20', 'pago', 'pagar', ['divida_id' => '16', 'tipo_lancamento' => 'acrescimo']),
            $conta('Andre quitado', 300, '2026-11-01', 'pago', 'pagar', ['divida_id' => '15', 'tipo_lancamento' => 'abatimento']),
            $conta('Conta paga', 99, '2026-12-12', 'pago'),
            $conta('Conta excluída', 99, '2026-12-12', '', 'excluido'),
            $conta('Muito longe', 99, '2027-02-01'),
        ]);

        $ml = fn ($id, $status, $sub, $dias = 1, $sm = 'paid') => [
            'origem' => 'mercadolivre', 'pedido_externo' => $id, 'mercadolivre_user_id' => '3392312651', 'status_marketplace' => $sm, 'valor_total' => 30,
            'data_pedido' => now()->subDays($dias), 'dados_marketplace' => json_encode(json_encode(['shipment' => ['status' => $status, 'substatus' => $sub, 'logistic_type' => 'xd_drop_off']])),
        ];
        $sh = fn ($id, $status, $prazo = null, $dias = 1) => [
            'origem' => 'shopee', 'pedido_externo' => $id, 'mercadolivre_user_id' => null, 'status_marketplace' => $status, 'valor_total' => 25,
            'data_pedido' => now()->subDays($dias), 'dados_marketplace' => json_encode(['ship_by_date' => $prazo]),
        ];
        DB::table('pedidos')->insert([
            $sh('SHP-ENV', 'READY_TO_SHIP', now()->subHour()->timestamp),
            $sh('SHP-RET', 'TO_RETURN'),
            $sh('SHP-OK', 'COMPLETED'),
            $ml('ML-ETQ', 'ready_to_ship', 'printed'),
            $ml('ML-NF', 'ready_to_ship', 'invoice_pending'),
            $ml('ML-ENTREGUE', 'delivered', null),
            $ml('ML-ANTIGO', 'ready_to_ship', 'printed', 45),
        ]);
    }
}
