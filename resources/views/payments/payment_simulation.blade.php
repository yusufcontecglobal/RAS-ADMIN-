<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Simulate Payment</title>
</head>
<body>
    <form mehtod="post" action="/test_payment">
        @csrf
        <input type="text" name="amount" placeholder="Amount">
        <input type="text" name="email" placeholder="email">
        <input type="text" name="age" placeholder="Age">
        <button>Pay</button>
    </form>
</body>
</html>
