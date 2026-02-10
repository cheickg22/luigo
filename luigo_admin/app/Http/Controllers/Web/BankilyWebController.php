<?php

namespace App\Http\Controllers\Web;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Payment\OwnerWallet;
use App\Models\Payment\OwnerWalletHistory;
use App\Jobs\Notifications\SendPushNotification;
use App\Models\Payment\UserWalletHistory;
use App\Models\Payment\DriverWalletHistory;
use App\Models\Payment\UserWallet;
use App\Models\Payment\DriverWallet;
use App\Base\Constants\Masters\WalletRemarks;
use GuzzleHttp\Client;
use Exception;
use Illuminate\Support\Facades\Log;

class BankilyWebController extends Controller
{
    // Méthode pour afficher le formulaire de chargement du wallet
    public function showLoadWalletForm(Request $request)
    {
        $payment_for = $request->input('payment_for');
        $user_id = (int)$request->input('user_id');
        $request_id = $request->input('request_id');

        $user = User::find($user_id);
        $clientPhone = ''; 
        $passcode = '';
        $amount = $request->input('amount');

        // Par défaut, définir la langue sur 'FR' (vous pouvez ajuster si besoin)
        $lang = $request->input('lang', 'FR');

        // Passer toutes les données à la vue, y compris la langue
        return view('bankily.wallet_load_form', compact('user', 'clientPhone', 'passcode', 'amount', 'lang'));
    }


    public function loadWallet(Request $request)
    {
        // Récupérer les informations de la requête
        $amount = (int) $request->input('amount');
        $user_id = (int) $request->input('user_id');
        $clientPhone = $request->input('clientPhone');
        $passcode = $request->input('passcode');
        $lang = $request->input('lang', 'FR');

        // Récupérer l'utilisateur depuis la base de données
        $user = User::find($user_id);

        // Vérifier si l'utilisateur existe
        if (!$user) {
            return redirect()->route('bankily.failure')->with('errorMessage', 'Utilisateur non trouvé.');
        }

        // Déterminer le rôle de l'utilisateur et choisir le modèle de wallet approprié
        if ($user->hasRole('user')) {
            $wallet_model = new UserWallet();
            $wallet_add_history_model = new UserWalletHistory();
            $user_id = $user->id;
        } elseif ($user->hasRole('driver')) {
            $wallet_model = new DriverWallet();
            $wallet_add_history_model = new DriverWalletHistory();
            $user_id = $user->driver->id;
        } elseif ($user->hasRole('owner')) {
            $wallet_model = new OwnerWallet();
            $wallet_add_history_model = new OwnerWalletHistory();
            $user_id = $user->owner->id;
        } else {
            return redirect()->route('bankily.failure')->with('errorMessage', 'Rôle d\'utilisateur ou relation non valide.');
        }

        try {
            // Étape 1 : Authentification pour obtenir le jeton
            $client = new Client();
            $authResponse = $client->post('https://ebankily.appspot.com/authentification', [
                'form_params' => [
                    'grant_type' => 'password',
                    'username' => 'luigo',
                    'password' => 'da272297-214e-4931-a72a-2b0a1992ef29',
                    'client_id' => 'ebankily'
                ]
                ]);

            $authData = json_decode($authResponse->getBody());

            if (isset($authData->error)) {
                return redirect()->route('bankily.failure')->with('errorMessage', $authData->error_description);
            }

            // Étape 2 : Effectuer le paiement via Bankily
            $operationId = uniqid(); // Génération d'un operationId unique
        $language = strtoupper($user->lang); // Use 'FR', 'EN', or 'AR' based on the user's language setting
        $paymentResponse = $client->post('https://ebankily.appspot.com/payment', [
            'headers' => [
                'Authorization' => 'Bearer ' . $authData->access_token,
                'Content-Type' => 'application/json',
                'Accept-Language' => $language // Set the language header based on user preference
            ],
            'json' => [
                'clientPhone' => $clientPhone,
                'passcode' => $passcode,
                'operationId' => $operationId,
                'amount' => (int) $amount,
                'language' => $language // Pass the language in the request body
            ]
        ]);

            $paymentData = json_decode($paymentResponse->getBody());

            if ($paymentData->errorCode == '0') {
                // Paiement réussi
                // Vérification de la transaction via Bankily
                $checkTransactionResponse = $client->post('https://ebankily.appspot.com/checkTransaction', [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $authData->access_token,
                        'Content-Type' => 'application/json'
                    ],
                    'json' => [
                        'operationId' => $operationId
                    ]
                ]);

                $checkTransactionData = json_decode($checkTransactionResponse->getBody());

                if ($checkTransactionData->errorCode == '0' && $checkTransactionData->status == 'TS') {

                    Log::info('Bankily: Transaction réussie', [
                        'user_id' => $user_id,
                        'amount' => $amount,
                        'transactionId' => $checkTransactionData->transactionId,
                        'wallet_model' => get_class($wallet_model)
                    ]);

                    // Message de succès en français
                    $successMessage = 'Votre recharge d\'un montant de ' . $amount . ' MRU effectuée avec succès. Transaction ID: ' . $checkTransactionData->transactionId;

                    // Vérification de la transaction réussie, mise à jour du wallet
                    $wallet = $wallet_model::firstOrCreate(['user_id' => $user_id]);
                    
                    Log::info('Bankily: Wallet avant mise à jour', [
                        'wallet_id' => $wallet->id ?? 'nouveau',
                        'amount_added' => $wallet->amount_added ?? 0,
                        'amount_balance' => $wallet->amount_balance ?? 0
                    ]);
                    
                    $wallet->amount_added += $amount;
                    $wallet->amount_balance += $amount;
                    $wallet->save();
                    
                    Log::info('Bankily: Wallet après mise à jour', [
                        'wallet_id' => $wallet->id,
                        'amount_added' => $wallet->amount_added,
                        'amount_balance' => $wallet->amount_balance
                    ]);

                    // Enregistrer l'historique de la transaction
                    $wallet_add_history_model::create([
                        'user_id' => $user_id,
                        'amount' => $amount,
                        'transaction_id' => $checkTransactionData->transactionId,
                        'remarks' => WalletRemarks::MONEY_DEPOSITED_TO_E_WALLET,
                        'is_credit' => true
                    ]);

                    // Envoyer une notification à l'utilisateur
                    $title = trans('push_notifications.amount_credited_to_your_wallet_title', [], $user->lang);
                    $body = trans('push_notifications.amount_credited_to_your_wallet_body', [], $user->lang);
                    dispatch(new SendPushNotification($user, $title, $body));

                    // Rediriger vers la page de confirmation avec succès et afficher la réponse de l'API
                    return view('bankily.wallet_confirmation', [
                        'apiResponse' => $checkTransactionData, 
                        'successMessage' => $successMessage,
                        'language' => $lang
                    ]);

                } else {
                    // Redirection en cas d'erreur dans la vérification
                    return redirect()->route('bankily.failure')->with('errorMessage', $checkTransactionData->errorMessage);
                }

            } else {
                // En cas d'erreur dans le paiement
                return redirect()->route('bankily.failure')->with('errorMessage', $paymentData->errorMessage ?? 'Le paiement a échoué. Veuillez réessayer.');
            }

        } catch (Exception $e) {
            // Gérer les erreurs d'API ou autres exceptions
            return redirect()->route('bankily.failure')->with('errorMessage', 'Une erreur est survenue : ' . $e->getMessage());
        }
    }

    // Méthode pour afficher la page de succès
    public function paymentSuccess()
    {
        return view('bankily.success');
    }

    // Méthode pour afficher la page d'échec
    public function paymentFailure()
    {
        return view('bankily.failure');
    }
}

