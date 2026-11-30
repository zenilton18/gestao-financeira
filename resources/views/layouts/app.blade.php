<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>

    <meta charset="utf-8">

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="stylesheet" href="{{ asset('css/navbar.css') }}">
<link rel="stylesheet" href="{{ asset('css/sidebar.css') }}">
<link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">


    <title>
        {{ config('app.name', 'ERP Financeiro') }}
    </title>


    {{-- Bootstrap --}}
    <link 
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >


    {{-- Bootstrap Icons --}}
    <link 
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
        rel="stylesheet"
    >


    @vite([
        'resources/css/app.css',
        'resources/js/app.js'
    ])

    {{-- Responsivo do layout (fica aqui para não depender da pasta pública do servidor) --}}
    <style>
        /* deixa o conteúdo encolher: sem isso tabelas largas "cortam" a tela no celular */
        .layout-conteudo { min-width: 0; }

        .btn-fechar-menu { display: none; margin-left: auto; border: none; background: transparent;
                           font-size: 20px; color: #6c757d; width: 40px; height: 40px; border-radius: 10px; }
        .btn-fechar-menu:hover { background: #f1f3f5; }

        /* links do menu: ícone e texto juntos (só o botão com seta usa space-between) */
        a.menu-item { justify-content: flex-start; gap: 12px; }

        .fundo-menu { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.45); z-index: 998; }

        /* desktop: o botão recolhe/mostra o menu */
        @media (min-width: 993px) {
            body.menu-recolhido .sidebar { display: none; }
        }

        /* tablet e celular: menu vira gaveta */
        @media (max-width: 992px) {
            .sidebar { top: 0; height: 100dvh; box-shadow: none; }
            .sidebar.show { box-shadow: 0 0 40px rgba(0,0,0,.25); }
            .btn-fechar-menu { display: inline-flex; align-items: center; justify-content: center; }
            body.menu-aberto { overflow: hidden; }
            body.menu-aberto .fundo-menu { display: block; }
        }

        @media (max-width: 576px) {
            .navbar-custom { height: 64px; padding: 0 12px; gap: 8px; }
            .navbar-left { gap: 10px; min-width: 0; }
            .navbar-titulo { min-width: 0; }
            .navbar-titulo small { display: none; }
            .btn-menu { width: 42px; height: 42px; flex: none; }
            .navbar-right { gap: 8px; }
            .navbar-right .icon-button:not(:first-child),
            .user-profile .user-nome,
            .user-profile .bi-chevron-down { display: none; }
            .user-profile { padding-left: 8px; border-left: none; }
            .user-avatar { width: 38px; height: 38px; }
            main.conteudo-principal { padding: 12px !important; }
            main.conteudo-principal .container-fluid { padding-left: 0; padding-right: 0; }
            .painel .numero, .vendas .numero { font-size: 1.15rem; }
            .painel .numero-hero { font-size: 1.8rem; }
        }
    </style>

</head>


<body>


<div class="d-flex">


    {{-- Sidebar ERP --}}
    <x-sidebar />



    <div class="fundo-menu" id="fundo-menu"></div>


    <div class="flex-grow-1 layout-conteudo">


        {{-- Navbar ERP --}}
        <x-navbar />



        <main class="p-4 conteudo-principal">


            @yield('content')


        </main>


    </div>


</div>




<script
src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
</script>

{{-- Menu lateral: abre/fecha sem depender do Alpine/Vite --}}
<script>
(() => {
    const menu = document.getElementById('menu-lateral');
    const botao = document.getElementById('botao-menu');
    const fundo = document.getElementById('fundo-menu');
    const fechar = document.getElementById('fechar-menu');
    if (!menu || !botao) return;

    const celular = () => window.matchMedia('(max-width: 992px)').matches;

    const abrir = (aberto) => {
        menu.classList.toggle('show', aberto);
        document.body.classList.toggle('menu-aberto', aberto);
        botao.setAttribute('aria-expanded', aberto ? 'true' : 'false');
    };

    botao.addEventListener('click', () => {
        if (celular()) {
            abrir(!menu.classList.contains('show'));
        } else {
            document.body.classList.toggle('menu-recolhido');
        }
    });

    fundo?.addEventListener('click', () => abrir(false));
    fechar?.addEventListener('click', () => abrir(false));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') abrir(false); });

    // ao tocar num link do menu no celular, fecha a gaveta
    menu.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => { if (celular()) abrir(false); }));

    // voltou para tela grande: limpa o estado da gaveta
    window.matchMedia('(max-width: 992px)').addEventListener('change', () => abrir(false));
})();
</script>


</body>


</html>