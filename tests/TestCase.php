<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * O .env local aponta para o banco de PRODUÇÃO e os testes apagam e recriam tabelas.
     * Logo depois de criar a aplicação (antes de qualquer migração), confere que o banco
     * é o SQLite em memória do phpunit.xml; se não for (ex.: config em cache), para tudo.
     */
    protected function refreshApplication()
    {
        parent::refreshApplication();

        $conexao = $this->app['config']->get('database.default');
        $banco = $this->app['config']->get("database.connections.{$conexao}.database");

        if ($conexao !== 'sqlite' || $banco !== ':memory:') {
            fwrite(STDERR, "\nTestes bloqueados: o banco não é o SQLite em memória ({$conexao}). Rode 'php artisan config:clear'.\n");
            exit(1);
        }
    }
}
