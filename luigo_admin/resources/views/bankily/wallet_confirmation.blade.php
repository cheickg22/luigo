<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmation de Chargement de Wallet</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css">
    <style>
        body {
            font-family: "Helvetica", sans-serif;
            background-color: #f8f9fa;
            margin: 0;
            padding: 0;
            direction: ltr; /* Direction du texte en français */
            text-align: left; /* Alignement du texte en français */
        }
        .container {
            max-width: 600px;
            margin: 50px auto;
            padding: 20px;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0px 4px 6px rgba(0, 0, 0, 0.1);
        }
        h2, h4 {
            text-align: center;
        }
        ul {
            list-style: none;
            padding: 0;
        }
        ul li {
            padding: 10px 0;
            border-bottom: 1px solid #ddd;
        }
        ul li:last-child {
            border-bottom: none;
        }
        .logo {
            display: block;
            margin: 0 auto;
            max-width: 200px;
        }
        .success-message {
            color: green;
            font-size: 18px;
        }
    </style>
</head>
<body>
    <div class="container text-center">
        <!-- Ajout du logo Bankily -->
        <img src="{{ asset('assets/img/bankily-logo.png')}}" class="img-fluid">

        <!-- Message de confirmation de succès -->
        <p class="success-message">{{ $successMessage }}</p>
    </div>
</body>
</html>
