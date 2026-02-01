<?php
// Includes admin header, which handles auth, session, and CSRF.
include_once __DIR__ . '/includes/admin_header.php';

$business_unit = 'SETH'; // This page is for SETH products

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['name'])) {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("Invalid CSRF token.");
    }

    // --- Input Processing ---
    $name = trim($_POST['name'] ?? '');
    $brand = trim($_POST['brand'] ?? '');
    $item_number = trim($_POST['item_number'] ?? '');
    $price = filter_input(INPUT_POST, 'price', FILTER_VALIDATE_FLOAT);
    $packaging = trim($_POST['packaging'] ?? '');
    $custom_attributes_raw = trim($_POST['custom_attributes'] ?? '');

    // --- Attribute Parsing ---
    $attributes = [];
    if (!empty($custom_attributes_raw)) {
        $lines = explode("\n", str_replace("\r", "", $custom_attributes_raw));
        foreach ($lines as $line) {
            if (strpos($line, '=') !== false) {
                list($key, $value) = explode('=', $line, 2);
                $key = trim($key);
                $value = trim($value);
                if (!empty($key)) {
                    $attributes[$key] = $value;
                }
            }
        }
    }
    $custom_attributes_json = !empty($attributes) ? json_encode($attributes) : null;

    // --- Image Handling ---
    $image_path = null;
    $errors = [];
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        // (Image upload logic remains the same as previous)
        $upload_dir = __DIR__ . '/../uploads/products/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        
        $file_info = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($file_info, $_FILES['image']['tmp_name']);
        finfo_close($file_info);

        $allowed_types = ['image/jpeg', 'image/png'];
        if (in_array($mime_type, $allowed_types)) {
            $image_name = uniqid() . '-' . basename($_FILES['image']['name']);
            $image_path = '/uploads/products/' . $image_name;
            if (!move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $image_name)) {
                $errors[] = "Failed to upload image.";
                $image_path = null;
            }
        } else {
            $errors[] = "Invalid file type. Only JPG and PNG are allowed.";
        }
    }
    
    // --- Validation ---
    if (empty($name)) $errors[] = "Product name is required.";
    if ($price === false || $price <= 0) $errors[] = "Price must be a positive number.";
    if (!empty($errors)) die(implode("<br>", $errors));

    // --- Database Insert ---
    $category = 'SETH'; // Default value
    $unit = 'SETH';     // Default value
    $active = 1;        // Default value
    $stock = 0;         // Default value

    $stmt = $conn->prepare("
        INSERT INTO products (name, brand, category, unit, active, price, packaging, stock, item_number, image, custom_attributes, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    
    $stmt->bind_param(
        "ssssisdisss",
        $name,
        $brand,
        $category,
        $unit,
        $active,
        $price,
        $packaging,
        $stock,
        $item_number,
        $image_path,
        $custom_attributes_json
    );
    
    if (!$stmt->execute()) {
        die("Execute failed: (" . $stmt->errno . ") " . $stmt->error);
    }
    
    $stmt->close();
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// Fetch products for SETH with search
$search = $_GET['search'] ?? '';
$sql = "SELECT * FROM products WHERE unit = ?";
$params = ["s", $business_unit];

if (!empty($search)) {
    $sql .= " AND (item_number LIKE ? OR name LIKE ? OR brand LIKE ?)";
    $search_term = "%{$search}%";
    $params[0] .= "sss";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

$stmt = $conn->prepare($sql);
if ($stmt === false) {
    die("Error preparing the statement: " . $conn->error);
}

$bind_names = [$params[0]];
for ($i = 1; $i < count($params); $i++) {
    $bind_names[] = &$params[$i];
}
call_user_func_array([$stmt, 'bind_param'], $bind_names);

$stmt->execute();
$products = $stmt->get_result();
?>

<h2>SETH Products</h2>

<form method="GET" action="">
    <input type="text" name="search" placeholder="Search by Item No, Name, Brand" value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
    <button type="submit">Search</button>
    <a href="admin_products.php">Clear</a>
</form>

<hr>

<form method="POST" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
    <input name="name" placeholder="Product Name" required>
    <input name="brand" placeholder="Brand">
    <input name="item_number" placeholder="Item Number">
    <input name="price" type="number" step="0.01" placeholder="Price" required>
    <input name="packaging" placeholder="Packaging (pcs, box)" required>
    
    <div>
        <label for="image">Product Image (JPG, PNG):</label>
        <input type="file" name="image" id="image" accept=".jpg, .jpeg, .png">
    </div>

    <div>
        <label for="custom_attributes">Custom Attributes (one per line: attribute=value):</label>
        <textarea name="custom_attributes" id="custom_attributes" rows="4" placeholder="color=black
tip=fine
ink_type=permanent"></textarea>
    </div>

    <button>Add Product</button>
</form>

<hr>

<table border="1" cellpadding="5">
<tr>
    <th>Image</th>
    <th>Item Number</th>
    <th>Name</th>
    <th>Brand</th>
    <th>Price</th>
    <th>Packaging</th>
    <th>Date Added</th>
    <th>Action</th>
</tr>

<?php while($p = $products->fetch_assoc()): ?>
<tr>
    <td>
        <img src="<?php echo BASE_URL . ($p['image'] ?? '/uploads/default.png'); ?>" alt="<?= htmlspecialchars($p['name']) ?>" width="50">
    </td>
    <td><?= htmlspecialchars($p['item_number']) ?></td>
    <td><?= htmlspecialchars($p['name']) ?></td>
    <td><?= htmlspecialchars($p['brand']) ?></td>
    <td><?= number_format($p['price'], 2) ?></td>
    <td><?= htmlspecialchars($p['packaging']) ?></td>
    <td><?= date("M d, Y", strtotime($p['created_at'])) ?></td>
    <td>
        <a href="admin_product_edit.php?id=<?= $p['id'] ?>">Edit</a> |
        <form method="POST" action="admin_product_delete.php" style="display:inline;">
            <input type="hidden" name="id" value="<?= $p['id'] ?>">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
            <button type="submit" onclick="return confirm('Are you sure you want to delete this product?')">Delete</button>
        </form>
    </td>
</tr>
<?php endwhile; ?>
</table>

