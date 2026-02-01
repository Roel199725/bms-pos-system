<?php
include_once __DIR__ . '/includes/admin_header.php';

if (!isset($_GET['id']) || !filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT)) {
    die("Invalid product ID.");
}
$id = $_GET['id'];

$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    die("Product not found.");
}
$product = $result->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("Invalid CSRF token.");
    }
    
    // --- Input Validation ---
    $name = trim($_POST['name'] ?? '');
    $brand = trim($_POST['brand'] ?? '');
    $item_number = trim($_POST['item_number'] ?? '');
    $price = filter_input(INPUT_POST, 'price', FILTER_VALIDATE_FLOAT);
    $packaging = trim($_POST['packaging'] ?? '');
    $custom_fields = trim($_POST['custom_fields'] ?? '');

    $image_path = $product['image'];
    $errors = [];
    if (empty($name)) $errors[] = "Product name is required.";
    if ($price === false || $price <= 0) $errors[] = "Price must be a positive number.";
    if (empty($packaging)) $errors[] = "Packaging unit is required.";

    if (!empty($custom_fields) && json_decode($custom_fields) === null) {
        $errors[] = "Custom attributes must be valid JSON.";
    }

    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = __DIR__ . '/../uploads/products/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_info = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($file_info, $_FILES['image']['tmp_name']);
        finfo_close($file_info);

        $allowed_types = ['image/jpeg', 'image/png'];
        if (in_array($mime_type, $allowed_types)) {
            // Remove old image
            if ($product['image'] && file_exists(__DIR__ . '/..' . $product['image'])) {
                unlink(__DIR__ . '/..' . $product['image']);
            }
            $image_name = uniqid() . '-' . basename($_FILES['image']['name']);
            $image_path = '/uploads/products/' . $image_name;
            if (!move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $image_name)) {
                $errors[] = "Failed to upload image.";
                $image_path = $product['image']; // Revert to old image on failure
            }
        } else {
            $errors[] = "Invalid file type. Only JPG and PNG are allowed.";
        }
    }

    if (!empty($errors)) die(implode("<br>", $errors));

    $stmt = $conn->prepare("
        UPDATE products 
        SET name=?, brand=?, price=?, packaging=?, item_number=?, image=?, custom_fields=? 
        WHERE id=?
    ");
    $stmt->bind_param("ssdssssi", $name, $brand, $price, $packaging, $item_number, $image_path, $custom_fields, $id);
    $stmt->execute();

    header("Location: admin_products.php");
    exit;
}
?>

<h2>Edit Product: <?= htmlspecialchars($product['name']) ?></h2>

<form method="POST" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
    
    <label>Name:</label>
    <input name="name" value="<?= htmlspecialchars($product['name']) ?>" required>
    
    <label>Brand:</label>
    <input name="brand" value="<?= htmlspecialchars($product['brand']) ?>">
    
    <label>Item Number:</label>
    <input name="item_number" value="<?= htmlspecialchars($product['item_number']) ?>">
    
    <label>Price:</label>
    <input name="price" type="number" step="0.01" value="<?= htmlspecialchars($product['price']) ?>" required>
    
    <label>Packaging:</label>
    <input name="packaging" value="<?= htmlspecialchars($product['packaging']) ?>" required>
    
    <div>
        <label>Current Image:</label>
        <img src="<?php echo BASE_URL . ($product['image'] ?? '/uploads/default.png'); ?>" alt="<?= htmlspecialchars($product['name']) ?>" width="100">
    </div>

    <div>
        <label for="image">Upload New Image (JPG, PNG):</label>
        <input type="file" name="image" id="image" accept=".jpg, .jpeg, .png">
    </div>

    <div>
        <label for="custom_fields">Custom Attributes (JSON format):</label>
        <textarea name="custom_fields" id="custom_fields" rows="4"><?= htmlspecialchars($product['custom_fields']) ?></textarea>
    </div>
    
    <button>Update Product</button>
</form>