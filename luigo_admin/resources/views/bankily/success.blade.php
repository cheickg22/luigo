<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Paiement Réussi</title>
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css">
</head>
<body>
    <h3 style="color: green;">{{ $successMessage }}</h3>

    <h4>{{ __('Détails de la réponse API :') }}</h4>
    <pre>{{ json_encode($apiResponse, JSON_PRETTY_PRINT) }}</pre>
</body>
</html>