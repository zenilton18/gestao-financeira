<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Loja;
use App\Models\ShopeeConnection;
use App\Services\Shopee\ShopeeAuthService;

class ShopeeAuthController extends Controller
{

    public function callback(
        Request $request,
        ShopeeAuthService $service
    )
    {
        if (!$request->filled('code') || !$request->filled('shop_id')) {
            return redirect()->route('painel.vendas')
                ->withErrors(['shopee' => 'A Shopee não devolveu a loja. Entre com a conta da loja (não a conta principal) e tente de novo.']);
        }

        try {
            $token = $service->getAccessToken(
                $request->code,
                $request->shop_id
            );
        } catch (\Throwable $erro) {
            return redirect()->route('painel.vendas')
                ->withErrors(['shopee' => 'Erro ao conectar Shopee: ' . $erro->getMessage()]);
        }


        $connection = ShopeeConnection::updateOrCreate(

            [
                'shop_id' => $request->shop_id
            ],

            [

                'access_token' => $token['access_token'],


                'refresh_token' => $token['refresh_token'],


                'expires_at' => now()
                    ->addSeconds($token['expire_in'])

            ]

        );


        // liga a loja Shopee à conta escolhida no link (?loja_id=...)
        $mensagem = 'Shopee conectada! Loja ' . $connection->shop_id . '.';
        $lojaId = session()->pull('shopee_conectar_loja');
        $jaLigada = Loja::where('shopee_shop_id', (string) $connection->shop_id)->first();

        if ($jaLigada) {
            $mensagem .= " Conta {$jaLigada->nome}.";
        } elseif ($lojaId && ($loja = Loja::find($lojaId))) {
            $loja->update(['shopee_shop_id' => (string) $connection->shop_id]);
            $mensagem .= " Ligada à conta {$loja->nome}. Os pedidos chegam pelo webhook e pela busca de hora em hora.";
        }

        return redirect()->route('painel.vendas')->with('sucesso', $mensagem);

    }

}
