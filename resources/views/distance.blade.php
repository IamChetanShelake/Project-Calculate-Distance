<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Distance Calculator</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .glass-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
        }
        .form-control {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 10px;
            color: white;
            padding: 12px;
        }
        .form-control:focus {
            background: rgba(255, 255, 255, 0.15);
            border-color: #3498db;
            box-shadow: 0 0 0 0.2rem rgba(52, 152, 219, 0.25);
            color: white;
        }
        .form-control::placeholder {
            color: rgba(255, 255, 255, 0.7);
        }
        .form-label {
            color: #ecf0f1;
            font-weight: 500;
            margin-bottom: 8px;
        }
        .btn-calculate {
            background: linear-gradient(45deg, #3498db, #2980b9);
            border: none;
            border-radius: 25px;
            padding: 12px 30px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-calculate:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(52, 152, 219, 0.4);
        }
        .result-card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 20px;
            margin-top: 20px;
        }
        .address-display {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            border-left: 4px solid #3498db;
        }
        .distance-display {
            background: linear-gradient(45deg, rgba(46, 204, 113, 0.2), rgba(39, 174, 96, 0.2));
            border: 1px solid rgba(46, 204, 113, 0.3);
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            margin-top: 20px;
        }
        .coordinate-text {
            color: #bdc3c7;
            font-size: 0.9em;
        }
        .distance-value {
            font-size: 1.5em;
            font-weight: bold;
            color: #2ecc71;
            margin: 10px 0;
        }
        .title {
            color: #ecf0f1;
            text-align: center;
            margin-bottom: 30px;
            font-weight: 300;
        }
        .subtitle {
            color: #bdc3c7;
            font-size: 0.9em;
        }
    </style>
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="glass-card p-4">
                    <h2 class="title">Distance Calculator</h2>
                    <p class="subtitle text-center mb-4">Enter addresses or Google Maps links to calculate distance</p>

                    <form method="POST" action="{{ route('distance.calculate') }}">
                        @csrf
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="address1" class="form-label">Location 1</label>
                                <input type="text" class="form-control" id="address1" name="address1"
                                       value="{{ old('address1', $address1 ?? '') }}"
                                       placeholder="Enter address or Google Maps link" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="address2" class="form-label">Location 2</label>
                                <input type="text" class="form-control" id="address2" name="address2"
                                       value="{{ old('address2', $address2 ?? '') }}"
                                       placeholder="Enter address or Google Maps link" required>
                            </div>
                        </div>
                        <div class="text-center">
                            <button type="submit" class="btn btn-primary btn-calculate">Calculate Distance</button>
                        </div>
                    </form>

                    @if(isset($distance))
                        <div class="result-card">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="address-display">
                                        <h6 class="text-white mb-2">Location 1</h6>
                                        <p class="mb-1 text-truncate" title="{{ $address1 }}">{{ $address1 }}</p>
                                        @if($coords1)
                                            <p class="coordinate-text mb-0">
                                                📍 Lat: {{ $coords1['lat'] }}, Lng: {{ $coords1['lng'] }}
                                            </p>
                                        @endif
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="address-display">
                                        <h6 class="text-white mb-2">Location 2</h6>
                                        <p class="mb-1 text-truncate" title="{{ $address2 }}">{{ $address2 }}</p>
                                        @if($coords2)
                                            <p class="coordinate-text mb-0">
                                                📍 Lat: {{ $coords2['lat'] }}, Lng: {{ $coords2['lng'] }}
                                            </p>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="distance-display">
                                <h5 class="text-white mb-3">Distance Result</h5>
                                <div class="distance-value">{{ $distance }}</div>
                                @if(isset($distanceM) && isset($distanceKm))
                                    <div class="row text-center">
                                        <div class="col-6">
                                            <div class="text-white">
                                                <strong>{{ number_format($distanceM) }}</strong>
                                                <br><small class="text-muted">meters</small>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="text-white">
                                                <strong>{{ number_format($distanceKm, 2) }}</strong>
                                                <br><small class="text-muted">kilometers</small>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>