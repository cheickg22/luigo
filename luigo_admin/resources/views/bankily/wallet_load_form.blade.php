<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css">
    <style>
        body {
            font-family: "Moderat", "Inter", sans-serif;
            background-color: #f8f9fa;
            margin: 0;
            padding: 0;
            
        }
        .container {
            max-width: 400px;
            margin: 50px auto;
            padding: 20px;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0px 4px 6px rgba(0, 0, 0, 0.1);
        }
        h4 {
            text-align: center;
            margin-bottom: 20px;
        }
        .input-container {
            margin-bottom: 15px;
        }
        .input-container input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 25px;
            font-size: 16px;
        }
        #validate-button {
            width: 100%;
            background-color: #007BFF;
            color: white;
            padding: 12px;
            border: none;
            border-radius: 25px;
            font-size: 18px;
            cursor: pointer;
        }
        #validate-button:hover {
            background-color: #0056b3;
        }
        .text-center {
            text-align: center;
        }
        .code-bpay {
            font-weight: bold;
            font-size: 18px;
            color: #333;
            display: flex;
            align-items: center;
            justify-content: {{ app()->getLocale() == 'ar' ? 'flex-end' : 'flex-start' }};
            margin-bottom: 10px;
        }
        .code-bpay span {
            font-size: 16px;
            padding: 8px;
            margin-right: 20px;
            background-color: #f0f0f0;
            border-radius: 5px;
        }
        .code-bpay i {
            cursor: pointer;
            color: #007BFF;
            font-size: 20px;
            margin-right: 60px;
        }
        .code-bpay a {
            text-decoration: none;
            color: #007BFF;
        }
        .code-bpay a:hover {
            color: #0056b3;
        }
        #loading-page {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(255, 255, 255, 0.9);
            z-index: 9999;
            text-align: center;
        }
        #loading-page img {
            width: 150px;
            margin-top: 20px;
        }
        #loading-page h2 {
            margin-top: 20px;
            color: #333;
        }
        #copy-confirm {
            display: none;
            color: green;
            text-align: center;
            margin-bottom: 10px;
        }
        /* Autres styles... */
        .language-selector {
            text-align: center;
            margin-top: 15px;
            font-size: 16px;
        }
        .language-selector a {
            margin: 0 10px;
            text-decoration: none;
            color: #007BFF;
        }
        .language-selector a:hover {
            text-decoration: underline;
            color: #0056b3;
        }
    </style>
</head>
<body>

<!-- Conteneur principal -->
<div class="container">
    <!-- Logo Bankily -->
    <div class="text-center mb-3">
        <img src="{{ asset('assets/img/bankily-logo.png')}}" class="img-fluid">
        <h1>{{ (int) $amount }} MRU</h1>
    </div>

    <!-- Code B-PAY -->
    <div class="code-bpay">
        <label for="merchant_code">Code B-PAY :</label>
        <span id="merchant_code">019928</span>
        <i class="fas fa-copy" onclick="copyToClipboard('merchant_code')" title="Copier le code"></i>
        <a href="https://www.youtube.com/watch?v=exemple" target="_blank" title="Aide">
            <i class="fas fa-question-circle"></i>
        </a>
    </div>

    <!-- Message de confirmation de copie -->
    <div id="copy-confirm">Code copié !</div>

    <!-- Formulaire -->
    <form action="{{ route('bankily.wallet.load') }}" method="POST" onsubmit="showLoadingPage()">
        @csrf
        <!-- Champ caché pour l'ID de l'utilisateur -->
        <input type="hidden" name="user_id" value="{{ $user->id }}">

         <!-- Champ Montant -->
        <div class="input-container">
            <input type="number" name="amount" placeholder="Entrez le montant" value="{{ (int) $amount }}" required>
        </div>

         <!-- Champ Numéro Bankily -->
        <div class="input-container">
            <input type="text" name="clientPhone" placeholder="Numéro de téléphone Bankily" value="{{ $clientPhone }}" required>
        </div>

        <!-- Champ Passcode -->
        <div class="input-container">
            <input type="password" name="passcode" placeholder="Code secret" required>
        </div>

       <!-- Bouton Valider -->
        <button type="submit" id="validate-button">Valider le paiement</button>
    </form>
</div>

<div id="loading-page">
    <img src="{{ asset('assets/img/bankily-logo.png') }}" alt="Bankily Logo">
    <h2>Traitement en cours</h2>
    <p>Veuillez patienter pendant que nous traitons votre paiement...</p>
    <p>Montant : {{ (int) $amount }} MRU</p>
    <div class="spinner-border" role="status">
        <span class="visually-hidden">Chargement</span>
    </div>
</div>

<script>
    function copyToClipboard(elementId) {
        var copyText = document.getElementById(elementId).innerText;
        var textarea = document.createElement("textarea");
        textarea.value = copyText;
        document.body.appendChild(textarea);
        textarea.select();
        document.execCommand("copy");
        document.body.removeChild(textarea);
        document.getElementById('copy-confirm').style.display = 'block';
        setTimeout(() => {
            document.getElementById('copy-confirm').style.display = 'none';
        }, 2000);
    }

    function showLoadingPage() {
        document.getElementById('loading-page').style.display = 'block';
    }
</script>

</body>
</html>
