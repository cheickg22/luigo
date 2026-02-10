<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Échec du paiement</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .container {
            max-width: 600px;
            margin-top: 50px;
        }
        .card {
            border: none;
            box-shadow: 0px 4px 8px rgba(0, 0, 0, 0.1);
            border-radius: 10px;
        }
        .card-body {
            padding: 30px;
        }
        .text-danger {
            color: #dc3545 !important;
        }
        .logo-bankily {
            max-width: 150px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>

    <div class="container">
        <div class="card">
            <div class="card-body text-center">
                <!-- Logo Bankily -->
                <img src="{{ asset('assets/img/bankily-logo.png') }}" alt="Bankily Logo" class="logo-bankily">

               <p>{{ session('errorMessage') }}</p>
            </div>
        </div>
    </div>

</body>
</html>
