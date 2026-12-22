<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teste E-mola</title>
</head>

<body>


    <form action="{{ route('emola.initiatePayment') }}">
        @csrf
        <input type="number" name="numero_telefone" placeholder="Digite seu número de telefone" required>

        <input type="number" name="valor" placeholder="Digite o valor" required>

        <input type="text" name="descricao" placeholder="Digite a descrição" required>

        <button type="submit">Enviar</button>

    </form>
</body>

</html>