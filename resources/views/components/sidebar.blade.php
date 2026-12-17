<aside class="sidebar" id="menu-lateral">


    {{-- Logo --}}
    <div class="sidebar-logo">

        <div class="logo-icon">
            <i class="bi bi-grid-1x2"></i>
        </div>


        <div>

            <h5 class="mb-0">
                Gestão ERP
            </h5>


            <small>
                Marketplace + Financeiro
            </small>

        </div>

        <button type="button" class="btn-fechar-menu" id="fechar-menu" aria-label="Fechar menu">
            <i class="bi bi-x-lg"></i>
        </button>

    </div>



    {{-- Menu --}}
    <nav class="sidebar-menu">


        {{-- Painel de vendas --}}
        <a href="{{ route('painel.vendas') }}"
           class="menu-item {{ request()->routeIs('painel.vendas*') ? 'active' : '' }}">
            <i class="bi bi-graph-up-arrow"></i>
            <span>
                Painel de vendas
            </span>
        </a>

        {{-- Vigia da loja --}}
        @php($alertasVigia = \App\Models\VigiaAlerta::whereNull('resolvido_em')->whereNull('visto_em')->whereIn('nivel', ['critico', 'atencao', 'oportunidade'])->count())
        <a href="{{ route('vigia') }}"
           class="menu-item {{ request()->routeIs('vigia*') ? 'active' : '' }}">
            <i class="bi bi-binoculars"></i>
            <span>
                Vigia da loja
                @if ($alertasVigia)
                    <span class="badge rounded-pill bg-danger ms-1">{{ $alertasVigia }}</span>
                @endif
            </span>
        </a>

        {{-- Avaliação de ads --}}
        <a href="{{ route('anuncios') }}"
           class="menu-item {{ request()->routeIs('anuncios*') ? 'active' : '' }}">
            <i class="bi bi-megaphone"></i>
            <span>
                Avaliação de ads
            </span>
        </a>

        {{-- Lista de pedidos (novo) --}}
        <a href="{{ route('vendas.pedidos') }}"
           class="menu-item {{ request()->routeIs('vendas.pedidos') ? 'active' : '' }}">
            <i class="bi bi-receipt"></i>
            <span>
                Pedidos
            </span>
        </a>

        {{-- Importar pedidos (planilhas dos marketplaces) --}}
        <a href="{{ route('tiktok-shop.importar') }}"
           class="menu-item {{ request()->routeIs('tiktok-shop.importar*') ? 'active' : '' }}">
            <i class="bi bi-file-earmark-arrow-up"></i>
            <span>
                Importar pedidos
            </span>
        </a>

        {{-- Importar produtos (catálogo das lojas) --}}
        <a href="{{ route('tiktok-shop.importar-produtos') }}"
           class="menu-item {{ request()->routeIs('tiktok-shop.importar-produtos*') ? 'active' : '' }}">
            <i class="bi bi-box-arrow-in-down"></i>
            <span>
                Importar produtos
            </span>
        </a>

        {{-- Catálogo de produtos --}}
        <a href="{{ route('catalogo.produtos') }}"
           class="menu-item {{ request()->routeIs('catalogo.produtos*') ? 'active' : '' }}">
            <i class="bi bi-tags"></i>
            <span>
                Meus produtos
            </span>
        </a>




        {{-- Financeiro --}}
        <div x-data="{ aberto:true }">


            <button
                class="menu-item menu-dropdown"
                @click="aberto=!aberto">


                <div>

                    <i class="bi bi-cash-stack"></i>


                    <span>
                        Financeiro
                    </span>


                </div>


                <i class="bi"
                   :class="aberto ? 'bi-chevron-down' : 'bi-chevron-right'">
                </i>


            </button>



            <div
                x-show="aberto"
                x-transition
                class="submenu">


                <a href="/lancamento/cadastro"
                   class="submenu-item">

                    Novo Lançamento

                </a>


                <a href="#"
                   class="submenu-item">

                    Contas a Pagar

                </a>


                <a href="#"
                   class="submenu-item">

                    Contas a Receber

                </a>


                <a href="#"
                   class="submenu-item">

                    Fluxo de Caixa

                </a>


            </div>


        </div>





    </nav>





    {{-- Usuário --}}
    <div class="sidebar-footer">


        <div class="user-avatar">


        </div>



        <div>




            <small class="d-block text-muted">

                Administrador

            </small>


        </div>


    </div>



</aside>