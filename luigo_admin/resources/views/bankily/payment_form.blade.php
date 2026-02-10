<form action="{{ route('bankily.payment') }}" method="POST">
    @csrf
    <input type="text" name="clientPhone" placeholder="Téléphone client" required>
    <input type="password" name="passcode" placeholder="Passcode" required>
    <input type="text" name="amount" placeholder="Montant" required>
    <button type="submit">Payer</button>
</form>
