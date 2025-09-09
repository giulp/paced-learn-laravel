<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $baseText->title }} - PacedLearn</title>
    
    <!-- Alpine.js -->
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    
    <!-- Livewire Styles -->
    @livewireStyles
    
    <!-- Custom Text Reader JavaScript -->
    <script src="{{ asset('js/text-reader.js') }}"></script>
    
    <style>
        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: #f9fafb;
            color: #111827;
        }
        
        .container {
            min-height: 100vh;
            padding: 1rem;
        }
    </style>
</head>
<body>
    <div class="container">
        @livewire('base-text-reader', ['baseText' => $baseText])
    </div>

    <!-- Livewire Scripts -->
    @livewireScripts
    
    <!-- Initialize Alpine after Livewire -->
    <script>
        document.addEventListener('livewire:load', function () {
            console.log('Livewire loaded, Alpine ready');
        });
    </script>
</body>
</html>
