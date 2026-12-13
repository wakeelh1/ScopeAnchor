<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
<style>
    html { font-family: 'Poppins', ui-sans-serif, system-ui, sans-serif; }
    body { font-size: 15px; line-height: 1.6; }
</style>

@vite(['resources/css/app.css', 'resources/js/app.js'])
