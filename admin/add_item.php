<?php
session_start();
include('inc/connection.php');

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../Register/login.php");
    exit();
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $price = floatval($_POST['price']);
    $points = intval($_POST['points']);
    $catagory = mysqli_real_escape_string($conn, $_POST['catagory']);

    // Handle image upload
    $image_path = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../menu/image/';

        // Create uploads directory if it doesn't exist
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_tmp = $_FILES['image']['tmp_name'];
        $file_name = $_FILES['image']['name'];
        $file_size = $_FILES['image']['size'];
        $file_type = $_FILES['image']['type'];
        
        // Get file extension
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        // Allowed file types
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        // Validate file type
        if (in_array($file_ext, $allowed_types)) {
            // Validate file size (max 5MB)
            if ($file_size <= 5 * 1024 * 1024) {
                // Generate unique filename
                $new_filename = uniqid() . '_' . time() . '.' . $file_ext;
                $target_path = $upload_dir . $new_filename;
                
                // Move uploaded file
                if (move_uploaded_file($file_tmp, $target_path)) {
                    $image_path = '/Finalproject/restaurantproject/menu/image/' . $new_filename;
                } else {
                    $message = "❌ Error uploading image.";
                }
            } else {
                $message = "❌ File size too large. Maximum 5MB allowed.";
            }
        } else {
            $message = "❌ Invalid file type. Only JPG, JPEG, PNG, GIF, and WEBP are allowed.";
        }
    } else {
        $message = "❌ Please select an image to upload.";
    }

    // Insert into database if image upload was successful
    if ($image_path && empty($message)) {
        $query = "INSERT INTO menu_items (name, description, price, points, catagory, image) 
                  VALUES ('$name', '$description', $price, $points, '$catagory', '$image_path')";

        if (mysqli_query($conn, $query)) {
            $message = "✅ Product added successfully!";
        } else {
            $message = "❌ Error: " . mysqli_error($conn);
            // Delete uploaded file if database insert failed
            if (file_exists($target_path)) {
                unlink($target_path);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add New Item</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background-color: hsla(210, 4%, 9%, 1);
            color: hsl(38, 61%, 73%);
            font-family: 'DM Sans', sans-serif;
            padding: 40px;
            min-height: 100vh;
        }

        .back-button {
            position: absolute;
            top: 30px;
            left: 30px;
            background: linear-gradient(135deg, hsla(210, 4%, 15%, 1), hsla(210, 4%, 12%, 1));
            color: hsl(38, 61%, 73%);
            padding: 12px 20px;
            border-radius: 10px;
            text-decoration: none;
            border: 1px solid hsl(38, 61%, 73%);
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
            z-index: 100;
        }

        .back-button:hover {
            background: hsl(38, 61%, 73%);
            color: hsla(210, 4%, 9%, 1);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
        }

        .form-container {
            max-width: 600px;
            margin: 80px auto 40px;
            background: linear-gradient(135deg, hsla(210, 4%, 15%, 1), hsla(210, 4%, 12%, 1));
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            border: 1px solid hsla(210, 4%, 25%, 1);
            position: relative;
            overflow: hidden;
        }

        .form-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, hsl(38, 61%, 73%), hsl(38, 61%, 85%));
        }

        .form-container h2 {
            font-size: 2em;
            font-weight: 700;
            margin-bottom: 30px;
            text-align: center;
            background: linear-gradient(135deg, hsl(38, 61%, 73%), hsl(38, 61%, 85%));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .form-group {
            margin-bottom: 25px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: hsl(38, 61%, 73%);
        }

        input, textarea, select {
            width: 100%;
            padding: 15px;
            border: 1px solid hsla(210, 4%, 25%, 1);
            border-radius: 8px;
            background-color: hsla(210, 4%, 9%, 1);
            color: hsl(38, 61%, 73%);
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        input:focus, textarea:focus, select:focus {
            outline: none;
            border-color: hsl(38, 61%, 73%);
            box-shadow: 0 0 0 3px hsla(38, 61%, 73%, 0.1);
        }

        textarea {
            resize: vertical;
            min-height: 100px;
        }

        .file-upload-container {
            position: relative;
            display: inline-block;
            width: 100%;
        }

        .file-upload-input {
            position: absolute;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }

        .file-upload-label {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 20px;
            border: 2px dashed hsla(210, 4%, 25%, 1);
            border-radius: 8px;
            background-color: hsla(210, 4%, 9%, 1);
            color: hsl(38, 61%, 73%);
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
        }

        .file-upload-label:hover {
            border-color: hsl(38, 61%, 73%);
            background-color: hsla(38, 61%, 73%, 0.05);
        }

        .file-upload-label.has-file {
            border-color: hsl(38, 61%, 73%);
            background-color: hsla(38, 61%, 73%, 0.1);
        }

        .file-info {
            margin-top: 10px;
            padding: 10px;
            background-color: hsla(210, 4%, 18%, 1);
            border-radius: 6px;
            font-size: 13px;
            display: none;
        }

        .file-info.show {
            display: block;
        }

        .image-preview {
            margin-top: 15px;
            text-align: center;
            display: none;
        }

        .image-preview.show {
            display: block;
        }

        .image-preview img {
            max-width: 200px;
            max-height: 200px;
            border-radius: 8px;
            border: 1px solid hsla(210, 4%, 25%, 1);
        }

        .submit-button {
            background: linear-gradient(135deg, hsl(38, 61%, 73%), hsl(38, 61%, 65%));
            color: hsla(210, 4%, 9%, 1);
            padding: 15px 30px;
            margin-top: 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-family: 'DM Sans', sans-serif;
            font-weight: 600;
            font-size: 16px;
            width: 100%;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .submit-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
        }

        .submit-button:active {
            transform: translateY(0);
        }

        .message {
            margin-top: 20px;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            font-weight: 500;
        }

        .message:not(:empty) {
            background-color: hsla(210, 4%, 18%, 1);
            border: 1px solid hsla(210, 4%, 25%, 1);
        }

        .file-requirements {
            font-size: 12px;
            color: hsla(38, 61%, 73%, 0.7);
            margin-top: 5px;
        }

        /* Loading animation */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid hsla(210, 4%, 25%, 1);
            border-radius: 50%;
            border-top-color: hsla(210, 4%, 9%, 1);
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Responsive design */
        @media (max-width: 768px) {
            body {
                padding: 20px;
            }

            .back-button {
                top: 20px;
                left: 20px;
                padding: 10px 15px;
                font-size: 14px;
            }

            .form-container {
                margin: 60px auto 20px;
                padding: 30px 20px;
            }

            .form-container h2 {
                font-size: 1.5em;
            }
        }
    </style>
</head>
<body>
    <a href="admin_dashboard.php" class="back-button">
        <i class="fas fa-arrow-left"></i>
        Back to Dashboard
    </a>

    <div class="form-container">
        <h2><i class="fas fa-plus-circle"></i> Add New Menu Item</h2>
        <form method="POST" enctype="multipart/form-data" id="addItemForm">
            <div class="form-group">
                <label for="name"><i class="fas fa-utensils"></i> Item Name</label>
                <input type="text" id="name" name="name" required placeholder="Enter item name">
            </div>

            <div class="form-group">
                <label for="description"><i class="fas fa-align-left"></i> Description</label>
                <textarea id="description" name="description" rows="4" required placeholder="Enter item description"></textarea>
            </div>

            <div class="form-group">
                <label for="price"><i class="fas fa-dollar-sign"></i> Price ($)</label>
                <input type="number" id="price" step="0.01" name="price" required placeholder="0.00" min="0">
            </div>

            <div class="form-group">
                <label for="points"><i class="fas fa-star"></i> Points</label>
                <input type="number" id="points" name="points" required placeholder="Enter points value" min="0">
            </div>

            <div class="form-group">
                <label for="catagory"><i class="fas fa-tags"></i> Category</label>
                <select id="catagory" name="catagory" required>
                    <option value="">Select a category</option>
                    <option value="appetizers">Appetizers</option>
                    <option value="main_courses">Main Courses</option>
                    <option value="deserts">Desserts</option>
                </select>
            </div>

            <div class="form-group">
                <label for="image"><i class="fas fa-image"></i> Product Image</label>
                <div class="file-upload-container">
                    <input type="file" id="image" name="image" class="file-upload-input" accept="image/*" required>
                    <label for="image" class="file-upload-label" id="fileLabel">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <span>Click to upload image or drag and drop</span>
                    </label>
                </div>
                <div class="file-requirements">
                    Supported formats: JPG, JPEG, PNG, GIF, WEBP (Max size: 5MB)
                </div>
                <div class="file-info" id="fileInfo"></div>
                <div class="image-preview" id="imagePreview">
                    <img id="previewImg" src="" alt="Preview">
                </div>
            </div>

            <button type="submit" class="submit-button" id="submitBtn">
                <i class="fas fa-plus"></i>
                Add Item to Menu
            </button>
        </form>
        
        <?php if (!empty($message)): ?>
            <div class="message"><?= $message ?></div>
        <?php endif; ?>
    </div>

    <script>
        const fileInput = document.getElementById('image');
        const fileLabel = document.getElementById('fileLabel');
        const fileInfo = document.getElementById('fileInfo');
        const imagePreview = document.getElementById('imagePreview');
        const previewImg = document.getElementById('previewImg');
        const submitBtn = document.getElementById('submitBtn');
        const form = document.getElementById('addItemForm');

        fileInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            
            if (file) {
                // Update label
                fileLabel.classList.add('has-file');
                fileLabel.innerHTML = `
                    <i class="fas fa-check-circle"></i>
                    <span>File selected: ${file.name}</span>
                `;
                
                // Show file info
                const fileSize = (file.size / 1024 / 1024).toFixed(2);
                fileInfo.innerHTML = `
                    <strong>File Details:</strong><br>
                    Name: ${file.name}<br>
                    Size: ${fileSize} MB<br>
                    Type: ${file.type}
                `;
                fileInfo.classList.add('show');
                
                // Show image preview
                if (file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        previewImg.src = e.target.result;
                        imagePreview.classList.add('show');
                    };
                    reader.readAsDataURL(file);
                }
            } else {
                // Reset to default state
                fileLabel.classList.remove('has-file');
                fileLabel.innerHTML = `
                    <i class="fas fa-cloud-upload-alt"></i>
                    <span>Click to upload image or drag and drop</span>
                `;
                fileInfo.classList.remove('show');
                imagePreview.classList.remove('show');
            }
        });

        // Drag and drop functionality
        fileLabel.addEventListener('dragover', function(e) {
            e.preventDefault();
            this.style.borderColor = 'hsl(38, 61%, 73%)';
            this.style.backgroundColor = 'hsla(38, 61%, 73%, 0.1)';
        });

        fileLabel.addEventListener('dragleave', function(e) {
            e.preventDefault();
            if (!fileInput.files[0]) {
                this.style.borderColor = 'hsla(210, 4%, 25%, 1)';
                this.style.backgroundColor = 'hsla(210, 4%, 9%, 1)';
            }
        });

        fileLabel.addEventListener('drop', function(e) {
            e.preventDefault();
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                fileInput.files = files;
                fileInput.dispatchEvent(new Event('change'));
            }
        });

        // Form submission with loading state
        form.addEventListener('submit', function(e) {
            submitBtn.innerHTML = '<span class="loading"></span> Adding Item...';
            submitBtn.disabled = true;
        });

        // Validate file size and type before submission
        form.addEventListener('submit', function(e) {
            const file = fileInput.files[0];
            if (file) {
                const maxSize = 5 * 1024 * 1024; // 5MB
                const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
                
                if (file.size > maxSize) {
                    e.preventDefault();
                    alert('File size too large. Maximum 5MB allowed.');
                    submitBtn.innerHTML = '<i class="fas fa-plus"></i> Add Item to Menu';
                    submitBtn.disabled = false;
                    return;
                }
                
                if (!allowedTypes.includes(file.type)) {
                    e.preventDefault();
                    alert('Invalid file type. Only JPG, JPEG, PNG, GIF, and WEBP are allowed.');
                    submitBtn.innerHTML = '<i class="fas fa-plus"></i> Add Item to Menu';
                    submitBtn.disabled = false;
                    return;
                }
            }
        });

        // Auto-hide success message after 5 seconds
        const message = document.querySelector('.message');
        if (message && message.textContent.includes('✅')) {
            setTimeout(() => {
                message.style.opacity = '0';
                setTimeout(() => {
                    message.style.display = 'none';
                }, 300);
            }, 5000);
        }
    </script>
</body>
</html>