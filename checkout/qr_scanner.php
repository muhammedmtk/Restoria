<?php 
session_start();
if (!isset($_SESSION['id']) || !in_array($_SESSION['role'], ['admin', 'employee'])) {
    header("Location: unauthorized.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Restaurant Barcode Scanner</title>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;700&display=swap" rel="stylesheet">
  <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
  <style>
    * {
      box-sizing: border-box;
    }

    body {
      margin: 0;
      padding: 20px;
      background-color: hsla(210, 4%, 9%, 1);
      color: hsl(38, 61%, 73%);
      font-family: 'DM Sans', sans-serif;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      min-height: 100vh;
      text-align: center;
    }

    .container {
      background: rgba(255, 255, 255, 0.1);
      backdrop-filter: blur(10px);
      border-radius: 20px;
      padding: 30px;
      box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
      border: 1px solid rgba(255, 255, 255, 0.2);
      max-width: 500px;
      width: 100%;
    }

    h1 {
      margin-bottom: 30px;
      font-size: 2rem;
      font-weight: 700;
      text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
    }

    #reader {
      width: 100%;
      max-width: 400px;
      height: 400px;
      margin: 0 auto 20px;
      border: 3px solid rgba(255, 255, 255, 0.3);
      border-radius: 15px;
      overflow: hidden;
      background: rgba(0, 0, 0, 0.8);
      position: relative;
    }

    .scanner-overlay {
      position: absolute;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      width: 250px;
      height: 250px;
      border: 2px solid #4CAF50;
      border-radius: 10px;
      z-index: 10;
      pointer-events: none;
    }

    .scanner-overlay::before {
      content: '';
      position: absolute;
      top: -10px;
      left: -10px;
      right: -10px;
      bottom: -10px;
      border: 2px solid rgba(76, 175, 80, 0.3);
      border-radius: 15px;
      animation: pulse 2s infinite;
    }

    @keyframes pulse {
      0% { opacity: 1; transform: scale(1); }
      50% { opacity: 0.5; transform: scale(1.05); }
      100% { opacity: 1; transform: scale(1); }
    }

    .message {
      font-size: 1.1rem;
      margin-top: 20px;
      padding: 15px;
      border-radius: 10px;
      font-weight: 500;
      transition: all 0.3s ease;
    }

    .message.waiting {
      background: rgba(255, 255, 255, 0.1);
      border: 1px solid rgba(255, 255, 255, 0.3);
    }

    .message.success {
      background: rgba(76, 175, 80, 0.2);
      border: 1px solid #4CAF50;
      color: #4CAF50;
    }

    .message.error {
      background: rgba(244, 67, 54, 0.2);
      border: 1px solid #f44336;
      color: #f44336;
    }

    .message.info {
      background: rgba(255, 193, 7, 0.2);
      border: 1px solid #ffc107;
      color: #ffc107;
    }

    .message.processing {
      background: rgba(33, 150, 243, 0.2);
      border: 1px solid #2196F3;
      color: #2196F3;
    }

    .restart-btn {
      margin-top: 20px;
      padding: 12px 24px;
      background: rgba(255, 255, 255, 0.2);
      border: 1px solid rgba(255, 255, 255, 0.3);
      border-radius: 25px;
      color: hsl(38, 61%, 73%);
      font-family: 'DM Sans', sans-serif;
      font-size: 1rem;
      cursor: pointer;
      transition: all 0.3s ease;
      display: none;
    }

    .restart-btn:hover {
      background: rgba(255, 255, 255, 0.3);
      transform: translateY(-2px);
    }

    .controls {
      margin-top: 15px;
      display: flex;
      gap: 10px;
      justify-content: center;
      flex-wrap: wrap;
    }

    .control-btn {
      padding: 8px 16px;
      background: rgba(255, 255, 255, 0.15);
      border: 1px solid rgba(255, 255, 255, 0.3);
      border-radius: 20px;
      color: hsl(38, 61%, 73%);
      font-family: 'DM Sans', sans-serif;
      font-size: 0.9rem;
      cursor: pointer;
      transition: all 0.3s ease;
    }

    .control-btn:hover {
      background: rgba(255, 255, 255, 0.25);
    }

    .control-btn:disabled {
      opacity: 0.5;
      cursor: not-allowed;
    }

    .tips {
      margin-top: 20px;
      padding: 15px;
      background: rgba(255, 255, 255, 0.05);
      border-radius: 10px;
      font-size: 0.9rem;
      line-height: 1.5;
    }

    .tips h3 {
      margin: 0 0 10px 0;
      color: #4CAF50;
    }

    .tips ul {
      margin: 0;
      padding-left: 20px;
      text-align: left;
    }

    .tips li {
      margin-bottom: 5px;
    }

    /* Custom scanner styles */
    #reader__dashboard_section {
      display: block !important;
      background: rgba(255, 255, 255, 0.1) !important;
      border-radius: 10px !important;
      margin-top: 10px !important;
      padding: 10px !important;
    }

    #reader__dashboard_section button {
      background: rgba(255, 255, 255, 0.2) !important;
      border: 1px solid rgba(255, 255, 255, 0.3) !important;
      color: hsl(38, 61%, 73%) !important;
      border-radius: 5px !important;
      padding: 8px 12px !important;
      margin: 5px !important;
      cursor: pointer !important;
      font-size: 0.8rem !important;
    }

    #reader__dashboard_section button:hover {
      background: rgba(255, 255, 255, 0.3) !important;
    }

    #reader__scan_region {
      border-radius: 10px !important;
    }

    #reader__scan_region video {
      border-radius: 10px !important;
    }

    @media (max-width: 480px) {
      .container {
        margin: 10px;
        padding: 20px;
        max-width: 95%;
      }
      
      h1 {
        font-size: 1.5rem;
      }
      
      #reader {
        height: 320px;
        max-width: 320px;
      }

      .scanner-overlay {
        width: 200px;
        height: 200px;
      }

      .controls {
        flex-direction: column;
        align-items: center;
      }

      .control-btn {
        width: 100%;
        max-width: 200px;
      }
    }
  </style>
</head>
<body>
  <div style="position: fixed; top: 15px; left: 15px; z-index: 2000;">
  <button onclick="history.back()" style="
    padding: 10px 16px;
    border-radius: 8px;
    border: 1px solid hsl(38, 61%, 73%);
    background-color: hsla(210, 4%, 15%, 1);
    color: hsl(38, 61%, 73%);
    font-size: 0.95rem;
    cursor: pointer;
    transition: 0.3s;
  ">Back</button>
</div>

  <div class="container">
    <h1>Restaurant Barcode Scanner</h1>
    <div id="reader">
      <div class="scanner-overlay"></div>
    </div>
    <div class="message waiting" id="message">Initializing camera...</div>
    
    <div class="controls">
      <button class="control-btn" id="torchBtn" onclick="toggleTorch()" style="display: none;">
        💡 Toggle Flash
      </button>
      <button class="control-btn" id="switchCameraBtn" onclick="switchCamera()" style="display: none;">
        🔄 Switch Camera
      </button>
    </div>
    
    <button class="restart-btn" id="restartBtn" onclick="restartScanner()">Scan Another Code</button>
    
    <div class="tips">
      <h3>📋 Scanning Tips:</h3>
      <ul>
        <li>Hold the barcode steady within the green frame</li>
        <li>Ensure good lighting or use the flash button</li>
        <li>Keep the camera 4-8 inches from the barcode</li>
        <li>Make sure the barcode is not blurry or damaged</li>
        <li>Try switching cameras if available</li>
        <li>For barcodes, align horizontally for better scanning</li>
        <li>Clean the camera lens if scanning fails</li>
      </ul>
    </div>
  </div>

  <script>
    let html5QrcodeScanner;
    let isScanning = true;
    let currentCameraId = null;
    let availableCameras = [];
    let torchSupported = false;
    let torchEnabled = false;

    function updateMessage(text, type = 'waiting') {
      const messageEl = document.getElementById("message");
      messageEl.textContent = text;
      messageEl.className = `message ${type}`;
    }

    function showRestartButton() {
      document.getElementById("restartBtn").style.display = 'inline-block';
    }

    function hideRestartButton() {
      document.getElementById("restartBtn").style.display = 'none';
    }

    function showControls() {
      if (torchSupported) {
        document.getElementById("torchBtn").style.display = 'inline-block';
      }
      if (availableCameras.length > 1) {
        document.getElementById("switchCameraBtn").style.display = 'inline-block';
      }
    }

    function hideControls() {
      document.getElementById("torchBtn").style.display = 'none';
      document.getElementById("switchCameraBtn").style.display = 'none';
    }

    async function toggleTorch() {
      if (html5QrcodeScanner && torchSupported) {
        try {
          torchEnabled = !torchEnabled;
          updateMessage(torchEnabled ? "Flash turned on" : "Flash turned off", 'info');
        } catch (error) {
          console.error('Torch toggle error:', error);
          updateMessage("Flash control not available", 'error');
        }
      }
    }

    async function switchCamera() {
      if (availableCameras.length > 1) {
        const currentIndex = availableCameras.findIndex(camera => camera.deviceId === currentCameraId);
        const nextIndex = (currentIndex + 1) % availableCameras.length;
        currentCameraId = availableCameras[nextIndex].deviceId;
        
        const nextCameraLabel = availableCameras[nextIndex].label || 'Camera ' + (nextIndex + 1);
        updateMessage("Switching to: " + nextCameraLabel, 'info');
        restartScanner();
      }
    }

    function handleScanSuccess(decodedText, decodedResult) {
      if (!isScanning) return;
      
      isScanning = false;
      hideControls();
      
      console.log('Scanned data:', decodedText);
      console.log('Scan result:', decodedResult);
      
      updateMessage("✅ Barcode detected! Processing...", 'processing');

      // Stop the scanner immediately
      if (html5QrcodeScanner) {
        html5QrcodeScanner.clear().catch(err => console.error(err));
      }

      // Send the scanned data to process_barcode.php
      fetch('process_barcode.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: 'barcode_data=' + encodeURIComponent(decodedText) + '&format=' + encodeURIComponent(decodedResult.format?.formatName || 'unknown')
      })
      .then(response => {
        const contentType = response.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
          return response.text().then(text => {
            console.error('Server returned HTML instead of JSON:', text);
            throw new Error('Server error - invalid response');
          });
        }
        
        if (!response.ok) {
          throw new Error('Network response was not ok');
        }
        
        return response.json();
      })
      .then(data => {
        if (data.status === 'success') {
          // Show success message with points info
          if (data.points_added && data.points_added > 0) {
            updateMessage(`✅ Order confirmed! ${data.points_added} points added to customer account.`, 'success');
          } else {
            updateMessage(`✅ ${data.message}`, 'success');
          }
          
          // Redirect to display page after a short delay
          setTimeout(() => {
          window.location.href = 'display_order.php?order_id=' + data.order_id;
          }, 2000);
        } else {
          updateMessage(`❌ ${data.message}`, 'error');
          showRestartButton();
        }
      })
      .catch(error => {
        console.error('Error:', error);
        updateMessage("❌ Network or server error", 'error');
        showRestartButton();
      });
    }

    function handleScanFailure(error) {
      // Only log specific errors, don't display them to avoid spam
      if (!error.includes('NotFoundException') && !error.includes('No MultiFormat Readers')) {
        console.log('Scan attempt:', error);
      }
    }

    async function getCameras() {
      try {
        // Request camera permission first to get device labels
        const stream = await navigator.mediaDevices.getUserMedia({ video: true });
        // Stop the stream immediately after getting permission
        stream.getTracks().forEach(track => track.stop());
        
        const devices = await navigator.mediaDevices.enumerateDevices();
        availableCameras = devices.filter(device => device.kind === 'videoinput');
        
        console.log('All cameras found:', availableCameras.map(cam => ({ id: cam.deviceId, label: cam.label })));
        
        if (availableCameras.length === 0) {
          throw new Error('No cameras found');
        }
        
        // Prefer back camera if available
        const backCamera = availableCameras.find(camera => 
          camera.label && (
            camera.label.toLowerCase().includes('back') || 
            camera.label.toLowerCase().includes('rear') ||
            camera.label.toLowerCase().includes('environment') ||
            camera.label.toLowerCase().includes('facing back')
          )
        );
        
        // Use deviceId instead of id
        currentCameraId = backCamera ? backCamera.deviceId : availableCameras[0].deviceId;
        
        console.log('Available cameras:', availableCameras.length);
        console.log('Back camera found:', backCamera ? backCamera.label : 'No back camera');
        console.log('Selected camera:', currentCameraId);
        console.log('Selected camera label:', availableCameras.find(cam => cam.deviceId === currentCameraId)?.label || 'Unknown');
        
      } catch (error) {
        console.error('Camera enumeration error:', error);
        updateMessage("❌ Camera access error: " + error.message, 'error');
        showRestartButton();
      }
    }

    async function startScanner() {
      isScanning = true;
      hideRestartButton();
      hideControls();
      updateMessage("Starting camera...", 'waiting');
      
      try {
        // Get available cameras
        await getCameras();
        
        updateMessage("Camera ready - Point at restaurant barcode", 'waiting');
        
        const config = {
          fps: 15,
          qrbox: { width: 300, height: 300 },
          aspectRatio: 1.0,
          showTorchButtonIfSupported: true,
          showZoomSliderIfSupported: true,
          defaultZoomValueIfSupported: 1,
          rememberLastUsedCamera: true,
          supportedScanTypes: [Html5QrcodeScanType.SCAN_TYPE_CAMERA],
          formatsToSupport: [
            Html5QrcodeSupportedFormats.QR_CODE,
            Html5QrcodeSupportedFormats.CODE_128,
            Html5QrcodeSupportedFormats.CODE_39,
            Html5QrcodeSupportedFormats.CODE_93,
            Html5QrcodeSupportedFormats.CODABAR,
            Html5QrcodeSupportedFormats.EAN_13,
            Html5QrcodeSupportedFormats.EAN_8,
            Html5QrcodeSupportedFormats.UPC_A,
            Html5QrcodeSupportedFormats.UPC_E,
            Html5QrcodeSupportedFormats.DATA_MATRIX,
            Html5QrcodeSupportedFormats.PDF_417,
            Html5QrcodeSupportedFormats.AZTEC,
            Html5QrcodeSupportedFormats.ITF
          ]
        };

        // Use specific camera if available, otherwise use default
        if (currentCameraId && currentCameraId !== 'undefined') {
          config.cameraIdOrConfig = { deviceId: { exact: currentCameraId } };
        } else {
          // Fallback to environment facing camera
          config.cameraIdOrConfig = { facingMode: "environment" };
        }

        html5QrcodeScanner = new Html5QrcodeScanner("reader", config, false);
        
        html5QrcodeScanner.render(handleScanSuccess, handleScanFailure);
        
        // Show controls after scanner starts
        setTimeout(() => {
          showControls();
        }, 2000);
        
      } catch (error) {
        console.error('Scanner start error:', error);
        if (error.name === 'NotAllowedError') {
          updateMessage("❌ Camera permission denied. Please allow camera access and refresh the page.", 'error');
        } else if (error.name === 'NotFoundError') {
          updateMessage("❌ No camera found. Please check your device.", 'error');
        } else if (error.name === 'NotReadableError') {
          updateMessage("❌ Camera is being used by another application.", 'error');
        } else if (error.name === 'OverconstrainedError') {
          updateMessage("❌ Camera constraints not supported. Trying default camera...", 'info');
          // Try with default camera
          setTimeout(() => {
            currentCameraId = null;
            startScanner();
          }, 2000);
          return;
        } else {
          updateMessage("❌ Camera error: " + error.message, 'error');
        }
        showRestartButton();
      }
    }

    function restartScanner() {
      if (html5QrcodeScanner) {
        html5QrcodeScanner.clear().then(() => {
          setTimeout(() => {
            startScanner();
          }, 500);
        }).catch(err => {
          console.error(err);
          setTimeout(() => {
            startScanner();
          }, 500);
        });
      } else {
        startScanner();
      }
    }

    // Start the scanner when the page loads
    document.addEventListener('DOMContentLoaded', function() {
      // Check if browser supports required features
      if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        updateMessage("❌ Camera not supported in this browser", 'error');
        showRestartButton();
        return;
      }
      
      startScanner();
    });

    // Handle page visibility changes
    document.addEventListener('visibilitychange', function() {
      if (document.hidden) {
        // Page is hidden, pause scanner
        if (html5QrcodeScanner && isScanning) {
          html5QrcodeScanner.pause();
        }
      } else {
        // Page is visible, resume scanner
        if (html5QrcodeScanner && isScanning) {
          html5QrcodeScanner.resume();
        }
      }
    });
  </script>
</body>
</html>