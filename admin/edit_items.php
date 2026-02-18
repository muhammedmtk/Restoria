<?php
session_start();
include('inc/connection.php');

// التحقق من صلاحية المستخدم (يجب أن يكون أدمن)
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../Register/login.php");
    exit();
}

$message = "";
$message_type = "";

// التحقق من الاتصال بقاعدة البيانات
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// معالجة رفع الصور
if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
    $upload_dir = '../menu/image/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
    $new_filename = uniqid() . '.' . $file_extension;
    $upload_path = $upload_dir . $new_filename;
    
    if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
        // حفظ المسار النسبي في قاعدة البيانات
        $_POST['image'] = 'image/' . $new_filename;
    }
}

// حذف منتج باستخدام prepared statement
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    // جلب مسار الصورة قبل الحذف لحذفها من الخادم
    $image_query = $conn->prepare("SELECT image FROM menu_items WHERE item_id = ?");
    $image_query->bind_param("i", $id);
    $image_query->execute();
    $image_result = $image_query->get_result();
    $image_data = $image_result->fetch_assoc();
    
    $stmt = $conn->prepare("DELETE FROM menu_items WHERE item_id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        // حذف الصورة من الخادم إذا كانت موجودة
        if (!empty($image_data['image'])) {
            $image_path = '../menu/' . $image_data['image'];
            if (file_exists($image_path)) {
                unlink($image_path);
            }
        }
        $message = "Item deleted successfully.";
        $message_type = "success";
    } else {
        $message = "Error deleting item: " . mysqli_error($conn);
        $message_type = "error";
    }
    $stmt->close();
    $image_query->close();
}

// تحديث عنصر باستخدام prepared statement
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_id'])) {
    $id = intval($_POST['update_id']);
    $name = $_POST['name'];
    $description = $_POST['description'];
    $price = floatval($_POST['price']);
    $points = intval($_POST['points']);
    $catagory = $_POST['catagory'];
    
    // إذا تم رفع صورة جديدة، استخدمها، وإلا احتفظ بالصورة القديمة
    if (isset($_POST['image']) && !empty($_POST['image'])) {
        $image = $_POST['image'];
    } else {
        // جلب الصورة القديمة
        $old_image_query = $conn->prepare("SELECT image FROM menu_items WHERE item_id = ?");
        $old_image_query->bind_param("i", $id);
        $old_image_query->execute();
        $old_image_result = $old_image_query->get_result();
        $old_image_data = $old_image_result->fetch_assoc();
        $image = $old_image_data['image'];
        $old_image_query->close();
    }

    $stmt = $conn->prepare("UPDATE menu_items SET name=?, description=?, price=?, points=?, catagory=?, image=? WHERE item_id=?");
    $stmt->bind_param("ssdissi", $name, $description, $price, $points, $catagory, $image, $id);
    if ($stmt->execute()) {
        $message = "Item updated successfully.";
        $message_type = "success";
    } else {
        $message = "Error updating item: " . mysqli_error($conn);
        $message_type = "error";
    }
    $stmt->close();
}

// جلب كل العناصر من قاعدة البيانات مع فحص الأخطاء
$items = mysqli_query($conn, "SELECT * FROM menu_items");
if (!$items) {
    die("Error in query: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Menu Items</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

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
            line-height: 1.6;
            padding: 30px;
            min-height: 100vh;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 20px;
        }

        h1, h2 {
            color: hsl(38, 61%, 73%);
            font-weight: 600;
        }

        .top-buttons {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-family: 'DM Sans', sans-serif;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            font-size: 14px;
        }

        .btn-primary {
            background-color: hsl(38, 61%, 73%);
            color: hsla(210, 4%, 9%, 1);
        }

        .btn-secondary {
            background-color: hsla(210, 4%, 20%, 1);
            color: hsl(38, 61%, 73%);
            border: 1px solid hsl(38, 61%, 73%);
        }

        .btn-danger {
            background-color: #dc3545;
            color: white;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
        }

        .table-container {
            background-color: hsla(210, 4%, 15%, 1);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background-color: hsla(210, 4%, 20%, 1);
            padding: 15px;
            text-align: left;
            font-weight: 600;
            border-bottom: 2px solid hsl(38, 61%, 73%);
        }

        td {
            padding: 15px;
            border-bottom: 1px solid hsla(210, 4%, 25%, 1);
        }

        tr:hover {
            background-color: hsla(210, 4%, 18%, 1);
            transition: background-color 0.3s ease;
        }

        .item-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid hsl(38, 61%, 73%);
            background: hsla(210, 4%, 25%, 1);
        }

        .no-image-placeholder {
            width: 60px;
            height: 60px;
            background: hsla(210, 4%, 25%, 1);
            border: 2px solid hsl(38, 61%, 73%);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: hsl(38, 61%, 65%);
            font-size: 12px;
            text-align: center;
        }

        .actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 1000;
        }

        .modal.show {
            display: flex;
            align-items: center;
            justify-content: center;
            animation: modalShow 0.3s ease;
        }

        .modal-backdrop {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(5px);
        }

        .modal-content {
            background-color: hsla(210, 4%, 15%, 1);
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.5);
            max-width: 600px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            position: relative;
            animation: modalSlideIn 0.3s ease;
            border: 1px solid hsl(38, 61%, 73%);
        }

        .modal-header {
            padding: 20px 25px;
            border-bottom: 1px solid hsla(210, 4%, 25%, 1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 24px;
            color: hsl(38, 61%, 73%);
            cursor: pointer;
            padding: 5px;
            border-radius: 50%;
            width: 35px;
            height: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }

        .modal-close:hover {
            background-color: hsla(210, 4%, 25%, 1);
            transform: rotate(90deg);
        }

        .modal-body {
            padding: 25px;
        }

        .modal-footer {
            padding: 20px 25px;
            border-top: 1px solid hsla(210, 4%, 25%, 1);
            display: flex;
            justify-content: flex-end;
            gap: 15px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: hsl(38, 61%, 73%);
        }

        input, textarea, select {
            width: 100%;
            padding: 12px;
            background-color: hsla(210, 4%, 9%, 1);
            color: hsl(38, 61%, 73%);
            border: 1px solid hsl(38, 61%, 73%);
            border-radius: 8px;
            font-family: 'DM Sans', sans-serif;
            transition: all 0.3s ease;
        }

        input:focus, textarea:focus, select:focus {
            outline: none;
            border-color: hsl(38, 61%, 85%);
            box-shadow: 0 0 0 3px hsla(38, 61%, 73%, 0.2);
        }

        .image-upload-container {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .image-preview {
            width: 120px;
            height: 120px;
            border: 2px dashed hsl(38, 61%, 73%);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            position: relative;
            background: hsla(210, 4%, 9%, 1);
        }

        .image-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .image-preview.empty {
            color: hsl(38, 61%, 73%);
            font-size: 14px;
            text-align: center;
        }

        /* Message Styles */
        .message-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 2000;
            align-items: center;
            justify-content: center;
        }

        .message-modal.show {
            display: flex;
            animation: modalShow 0.3s ease;
        }

        .message-content {
            background-color: hsla(210, 4%, 15%, 1);
            padding: 30px;
            border-radius: 15px;
            text-align: center;
            max-width: 400px;
            width: 90%;
            animation: modalSlideIn 0.3s ease;
            border: 1px solid hsl(38, 61%, 73%);
        }

        .message-content.success {
            border-color: #28a745;
        }

        .message-content.error {
            border-color: #dc3545;
        }

        .message-icon {
            font-size: 48px;
            margin-bottom: 15px;
        }

        .message-icon.success {
            color: #28a745;
        }

        .message-icon.error {
            color: #dc3545;
        }

        /* Animations */
        @keyframes modalShow {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-50px) scale(0.9);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        /* Responsive */
        @media (max-width: 768px) {
            body {
                padding: 15px;
            }

            .header {
                flex-direction: column;
                align-items: flex-start;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            table {
                font-size: 14px;
            }

            th, td {
                padding: 10px;
            }

            .actions {
                flex-direction: column;
            }
        }

        .no-items {
            text-align: center;
            padding: 40px;
            color: hsl(38, 61%, 73%);
            font-size: 18px;
        }
        .toggle-btn {
    font-size: 14px;
    font-weight: 500;
    width: 120px;
    transition: 0.3s;
}
.toggle-btn:hover {
    opacity: 0.85;
}
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>Edit Menu Items</h2>
            <div class="top-buttons">
                <a href="admin_dashboard.php" class="btn btn-secondary">← Back to Dashboard</a>
                <a href="add_item.php" class="btn btn-primary">+ Add New Item</a>
            </div>
        </div>

        <div class="table-container">
            <?php if (mysqli_num_rows($items) == 0): ?>
                <div class="no-items">
                    <p>No items found in the database.</p>
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Image</th>
                            <th>Name</th>
                            <th>Price</th>
                            <th>Points</th>
                            <th>Category</th>
                            <th>Actions</th>
                            <th>Availability</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($item = mysqli_fetch_assoc($items)): ?>
                            <tr>
                                <td><?= htmlspecialchars($item['item_id']) ?></td>
                                <td>
                                    <?php 
                                    $image_path = '../menu/' . $item['image'];
                                    if (!empty($item['image']) && file_exists($image_path)): 
                                    ?>
                                        <img src="<?= htmlspecialchars($image_path) ?>" 
                                             class="item-image" 
                                             alt="<?= htmlspecialchars($item['name']) ?>"
                                             onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                        <div class="no-image-placeholder" style="display: none;">No Image</div>
                                    <?php else: ?>
                                        <div class="no-image-placeholder">No Image</div>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($item['name']) ?></td>
                                <td>$<?= htmlspecialchars($item['price']) ?></td>
                                <td><?= htmlspecialchars($item['points']) ?> pts</td>
                                <td><?= htmlspecialchars($item['catagory']) ?></td>
                                <td>
                                    <div class="actions">
                                        <button class="btn btn-primary" onclick="openEditModal(<?= htmlspecialchars(json_encode($item)) ?>)">
                                            Edit
                                        </button>
                                        <button class="btn btn-danger" onclick="confirmDelete(<?= $item['item_id'] ?>)">
                                            Delete
                                        </button>
                                    </div>
                                </td>
                               <td>
                                <button 
                                    class="btn btn-sm <?= $item['is_available'] ? 'btn-success' : 'btn-secondary' ?> toggle-availability-btn" 
                                    data-id="<?= $item['item_id'] ?>" 
                                    data-current="<?= $item['is_available'] ?>">
                                    <?= $item['is_available'] ? 'Available ✅' : 'Unavailable ❌' ?>
                                </button>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-backdrop" onclick="closeEditModal()"></div>
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit Menu Item</h3>
                <button class="modal-close" onclick="closeEditModal()">&times;</button>
            </div>
            <form method="POST" enctype="multipart/form-data" class="modal-body">
                <input type="hidden" id="editId" name="update_id">
                
                <div class="form-group">
                    <label>Name</label>
                    <input type="text" id="editName" name="name" required>
                </div>

                <div class="form-group">
                    <label>Description</label>
                    <textarea id="editDescription" name="description" rows="3"></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Price ($)</label>
                        <input type="number" id="editPrice" name="price" step="0.01" required>
                    </div>
                    <div class="form-group">
                        <label>Points</label>
                        <input type="number" id="editPoints" name="points" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>Category</label>
                    <select id="editCategory" name="catagory" required>
                        <option value="appetizers">Appetizers</option>
                        <option value="main_courses">Main Courses</option>
                        <option value="desserts">Desserts</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Image</label>
                    <div class="image-upload-container">
                        <input type="file" id="editImageFile" name="image" accept="image/*" onchange="previewImage(this)" style="display: none;">
                        <input type="hidden" id="editImagePath" name="image">
                        <button type="button" class="btn btn-primary" onclick="document.getElementById('editImageFile').click()">
                            📁 Upload Image
                        </button>
                        <div id="editImagePreview" class="image-preview empty">
                            Click to upload image
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeEditModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Item</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-backdrop" onclick="closeDeleteModal()"></div>
        <div class="modal-content">
            <div class="modal-header">
                <h3>Confirm Delete</h3>
                <button class="modal-close" onclick="closeDeleteModal()">&times;</button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this item? This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeDeleteModal()">Cancel</button>
                <button type="button" class="btn btn-danger" onclick="deleteItem()">Delete</button>
            </div>
        </div>
    </div>

    <!-- Message Modal -->
    <div id="messageModal" class="message-modal">
        <div class="modal-backdrop"></div>
        <div class="message-content" id="messageContent">
            <div class="message-icon" id="messageIcon"></div>
            <h3 id="messageTitle"></h3>
            <p id="messageText"></p>
            <button class="btn btn-primary" onclick="closeMessageModal()" style="margin-top: 20px;">OK</button>
        </div>
    </div>

    <script>
        let deleteItemId = null;

        // Edit Modal Functions
        function openEditModal(item) {
            document.getElementById('editId').value = item.item_id;
            document.getElementById('editName').value = item.name;
            document.getElementById('editDescription').value = item.description || '';
            document.getElementById('editPrice').value = item.price;
            document.getElementById('editPoints').value = item.points;
            document.getElementById('editCategory').value = item.catagory;
            document.getElementById('editImagePath').value = item.image || '';
            
            // Show current image
            const preview = document.getElementById('editImagePreview');
            if (item.image && item.image.trim() !== '') {
                // تحقق من وجود الصورة
                const img = new Image();
                img.onload = function() {
                    preview.innerHTML = `<img src="../menu/${item.image}" alt="Current image">`;
                    preview.classList.remove('empty');
                };
                img.onerror = function() {
                    preview.innerHTML = 'Image not found';
                    preview.classList.add('empty');
                };
                img.src = `../menu/${item.image}`;
            } else {
                preview.innerHTML = 'Click to upload image';
                preview.classList.add('empty');
            }
            
            document.getElementById('editModal').classList.add('show');
            document.body.style.overflow = 'hidden';
        }

        function closeEditModal() {
            document.getElementById('editModal').classList.remove('show');
            document.body.style.overflow = 'auto';
        }

        // Delete Modal Functions
        function confirmDelete(itemId) {
            deleteItemId = itemId;
            document.getElementById('deleteModal').classList.add('show');
            document.body.style.overflow = 'hidden';
        }

        function closeDeleteModal() {
            document.getElementById('deleteModal').classList.remove('show');
            document.body.style.overflow = 'auto';
            deleteItemId = null;
        }

        function deleteItem() {
            if (deleteItemId) {
                window.location.href = `edit_items.php?delete=${deleteItemId}`;
            }
        }

        // Image Preview Function
        function previewImage(input) {
            const preview = document.getElementById('editImagePreview');
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.innerHTML = `<img src="${e.target.result}" alt="Preview">`;
                    preview.classList.remove('empty');
                };
                
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Message Modal Functions
        function showMessage(title, text, type = 'success') {
            const modal = document.getElementById('messageModal');
            const content = document.getElementById('messageContent');
            const icon = document.getElementById('messageIcon');
            const titleEl = document.getElementById('messageTitle');
            const textEl = document.getElementById('messageText');
            
            titleEl.textContent = title;
            textEl.textContent = text;
            
            content.className = `message-content ${type}`;
            icon.className = `message-icon ${type}`;
            icon.textContent = type === 'success' ? '✓' : '✗';
            
            modal.classList.add('show');
            document.body.style.overflow = 'hidden';
            
            // Auto close after 3 seconds
            setTimeout(() => {
                closeMessageModal();
            }, 3000);
        }

        function closeMessageModal() {
            document.getElementById('messageModal').classList.remove('show');
            document.body.style.overflow = 'auto';
        }

        // Close modals on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeEditModal();
                closeDeleteModal();
                closeMessageModal();
            }
        });

        // Show message if exists
        <?php if (!empty($message)): ?>
            document.addEventListener('DOMContentLoaded', function() {
                showMessage(
                    '<?= $message_type === "success" ? "Success" : "Error" ?>',
                    '<?= addslashes($message) ?>',
                    '<?= $message_type ?>'
                );
            });
        <?php endif; ?>

        console.log('Edit Items page loaded successfully! 📝');

        document.querySelectorAll('.toggle-availability-btn').forEach(button => {
  button.addEventListener('click', () => {
    const itemId = button.getAttribute('data-id');
    const currentStatus = parseInt(button.getAttribute('data-current'));
    const newStatus = currentStatus === 1 ? 0 : 1;

    fetch('update_availability.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: `item_id=${itemId}&availability=${newStatus}`
    })
    .then(response => {
      if (!response.ok) throw new Error('Network response was not ok.');
      return response.text();
    })
    .then(() => {
      button.setAttribute('data-current', newStatus);
      button.classList.toggle('btn-success', newStatus === 1);
      button.classList.toggle('btn-secondary', newStatus === 0);
      button.innerHTML = newStatus === 1 ? 'Available ✅' : 'Unavailable ❌';
    })
    .catch(error => console.error('Error:', error));
  });
});

    </script>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
    $('.toggle-btn').click(function() {
        let button = $(this);
        let itemId = button.data('id');
        let currentStatus = button.data('current');
        let newStatus = currentStatus == 1 ? 0 : 1;

        $.ajax({
            url: '/Finalproject/restaurantproject/admin/update_availability.php',
            type: 'POST',
            data: {
                item_id: itemId,
                availability: newStatus
            },
            success: function(response) {
                button.data('current', newStatus);
                button.text(newStatus == 1 ? 'Available ✅' : 'Unavailable ❌');
            }
        });
    });
    </script>


</body>
</html>
<?php mysqli_close($conn); ?>