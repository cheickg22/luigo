<?php

namespace App\Http\Controllers\Api\V1\Payment\Bankily;

use Illuminate\Http\Request;
use App\Http\Controllers\ApiController;
use App\Models\Payment\UserWalletHistory;
use App\Models\Payment\DriverWalletHistory;
use App\Models\Payment\UserWallet;
use App\Models\Payment\DriverWallet;
use App\Models\Payment\OwnerWallet;
use App\Models\Payment\OwnerWalletHistory;
use App\Transformers\Payment\WalletTransformer;
use App\Transformers\Payment\DriverWalletTransformer;
use App\Transformers\Payment\OwnerWalletTransformer;
use App\Base\Constants\Masters\WalletRemarks;
use App\Jobs\Notifications\SendPushNotification;
use App\Jobs\NotifyViaMqtt;
use App\Base\Constants\Masters\PushEnums;
use Illuminate\Support\Facades\Log;
use GuzzleHttp\Client;

class BankilyController extends ApiController

{
    // Authentification
    public function authenticate(Request $request)
    {
        $client = new Client();
        $response = $client->post('https://ebankily.appspot.com/authentification', [
            'form_params' => [
                'grant_type' => 'password',
                'username' => 'luigo',
                'password' => 'da272297-214e-4931-a72a-2b0a1992ef29',
                'client_id' => 'ebankily'
            ]
        ]);
        return json_decode($response->getBody());
    }

    // Rafraîchir le token
    public function refreshToken(Request $request)
    {
        $client = new Client();
        $response = $client->post('https://ebankily.appspot.com/authentification', [
            'form_params' => [
                'grant_type' => 'refresh_token',
                'refresh_token' => $request->refresh_token,
                'client_id' => 'ebankily'
            ]
        ]);
        return json_decode($response->getBody());
    }

    // Paiement marchand
    public function processPayment(Request $request)
    {
        $client = new Client();
        $response = $client->post('https://ebankily.appspot.com/payment', [
            'headers' => [
                'Authorization' => 'Bearer ' . $request->access_token,
                'Content-Type' => 'application/json'
            ],
            'json' => [
                'clientPhone' => $request->clientPhone,
                'passcode' => $request->passcode,
                'operationId' => $request->operationId,
                'amount' => (int) $request->amount,
                'language' => 'FR' // Changez selon vos besoins
            ]
        ]);
        return json_decode($response->getBody());
    }

    // Vérification de la transaction
    public function checkTransaction(Request $request)
    {
        $client = new Client();
        $response = $client->post('https://ebankily-tst.appspot.com/checkTransaction', [
            'headers' => [
                'Authorization' => 'Bearer ' . $request->access_token,
                'Content-Type' => 'application/json'
            ],
            'json' => [
                'operationId' => $request->operationId
            ]
        ]);
        return json_decode($response->getBody());
    }
    public function addMoneyToWallet(Request $request)
    {
        $transaction_id = $request->input('transaction_id');
        $user = auth()->user(); // Récupération de l'utilisateur authentifié

        // Déterminer le rôle et les modèles associés
        if ($user->hasRole('user')) {
            $wallet_model = new UserWallet();
            $wallet_add_history_model = new UserWalletHistory();
            $user_id = $user->id;
        } elseif ($user->hasRole('driver')) {
            $wallet_model = new DriverWallet();
            $wallet_add_history_model = new DriverWalletHistory();
            $user_id = $user->driver->id;
        } else {
            $wallet_model = new OwnerWallet();
            $wallet_add_history_model = new OwnerWalletHistory();
            $user_id = $user->owner->id;
        }

        // Récupérer ou créer un portefeuille pour l'utilisateur
        $user_wallet = $wallet_model::firstOrCreate(['user_id' => $user_id]);
        $amount = (int) $request->input('amount');
        $user_wallet->amount_added += $amount;
        $user_wallet->amount_balance += $amount;
        $user_wallet->save();

        // Enregistrement de l'historique de l'ajout
        $wallet_add_history_model::create([
            'user_id' => $user_id,
            'amount' => $amount,
            'transaction_id' => $transaction_id,
            'remarks' => WalletRemarks::MONEY_DEPOSITED_TO_E_WALLET,
            'is_credit' => true
        ]);

        // Envoyer une notification de réussite
        $title = trans('push_notifications.amount_credited_to_your_wallet_title', [], $user->lang);
        $body = trans('push_notifications.amount_credited_to_your_wallet_body', [], $user->lang);

        dispatch(new SendPushNotification($user, $title, $body));

        // Transformer le résultat pour la réponse
        $result = $user->hasRole('user') 
            ? fractal($user_wallet, new WalletTransformer()) 
            : fractal($user_wallet, new DriverWalletTransformer());

        return $this->respondSuccess($result, 'money_added_successfully');
    }
}
