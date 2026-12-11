<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>NFC Scanner</title>
    <style>
        /* General Body Styling */
        body {
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 0;
            background: linear-gradient(135deg, #6dd5ed, #2193b0); /* Gradient background */
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100vh;
            color: #ffffff;
            text-align: center;
        }

        h1 {
            font-size: 2.2rem;
            font-weight: bold;
            margin-bottom: 30px;
            text-shadow: 2px 2px 5px rgba(0, 0, 0, 0.2);
        }

        #scan-button {
            padding: 12px 24px;
            font-size: 1.2rem;
            background-color: #ff7f50;
            color: #ffffff;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            transition: background-color 0.3s, transform 0.3s;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
        }

        #scan-button:hover {
            background-color: #e56744;
            transform: scale(1.05);
        }

        #result {
            margin-top: 20px;
            font-size: 1.1rem;
            color: #f8f9fa;
            font-weight: bold;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.2);
        }

        .button-group {
            margin-top: 30px;
            display: flex;
            gap: 15px;
        }

        .action-button {
            padding: 12px 24px;
            font-size: 1.1rem;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            transition: transform 0.3s, box-shadow 0.3s;
            color: #ffffff;
            text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.2);
        }

        .action-button.fine {
            background-color: #28a745;
            box-shadow: 0 4px 10px rgba(0, 128, 0, 0.4);
        }

        .action-button.fine:hover {
            background-color: #218838;
            transform: scale(1.1);
            box-shadow: 0 6px 15px rgba(0, 128, 0, 0.5);
        }

        .action-button.cancel {
            background-color: #dc3545;
            box-shadow: 0 4px 10px rgba(128, 0, 0, 0.4);
        }

        .action-button.cancel:hover {
            background-color: #c82333;
            transform: scale(1.1);
            box-shadow: 0 6px 15px rgba(128, 0, 0, 0.5);
        }

        /* Media Query for Mobile */
        @media (max-width: 480px) {
            h1 {
                font-size: 1.8rem;
            }

            #scan-button, .action-button {
                font-size: 1rem;
                padding: 10px 20px;
            }
        }
    </style>
</head>
<body>
    <h1>Scan NFC Tag</h1>
    <button id="scan-button" type="button" data-url="{{ route('fines.scan', [], false) }}">Scan NFC Tag</button>
    <div id="result" role="status"></div>
    
    <div class="button-group">
        <button id="fine-button" type="button" class="action-button fine" data-url="{{ route('fines.create', [], false) }}" disabled>Fine</button>
        <button id="cancel-button" type="button" class="action-button cancel" data-url="{{ route('police.dashboard', [], false) }}">Cancel</button>
    </div>

    <script src="{{ asset('js/nfc_scan.js') }}" defer></script>
</body>
</html>


