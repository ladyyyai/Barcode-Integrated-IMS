<?php
require_once 'db.php';

$ids = explode(',', $_GET['ids'] ?? '');
$placeholders = implode(',', array_fill(0, count($ids), '?'));

$stmt = $conn->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
$stmt->execute($ids);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
  <title>Print Barcodes</title>
  <style>
    * {
      box-sizing: border-box;
    }
    
    body {
      margin: 0;
      padding: 15px;
      font-family: Arial, sans-serif;
    }
    
    .barcode-grid {
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
      width: 100%;
    }
    
    .barcode-container {
      text-align: center;
      border: 1px solid #ddd;
      padding: 10px;
      border-radius: 4px;
      width: calc(20% - 8px);
      box-sizing: border-box;
    }
    
    svg.barcode-img {
      width: 100%;
      max-width: 200px;
      height: auto;
      margin: 0 auto;
      display: block;
    }
    
    .product-name {
      font-weight: bold;
      font-size: 12px;
      word-wrap: break-word;
      min-height: 36px;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    
    .error-msg {
      color: red;
      font-size: 12px;
      margin-top: 5px;
    }
    
    @media print {
      body { 
        margin: 0;
        padding: 10px;
      }
      .barcode-grid {
        display: flex !important;
      }
      .barcode-container { 
        page-break-inside: avoid;
      }
    }
  </style>
  <script src="js/JsBarcode.all.min.js"></script>
</head>
<body onload="window.print()">

<div class="barcode-grid">
<?php foreach ($products as $product): ?>
  <div class="barcode-container">
    <div class="product-name"><?= htmlspecialchars($product['product_name']) ?></div>
    <svg id="barcode-<?= $product['id'] ?>" class="barcode-img"></svg>
    <div id="error-<?= $product['id'] ?>" class="error-msg" style="display:none;"></div>
    <script>
      (function() {
        try {
          const barcodeValue = '<?= htmlspecialchars($product['barcode']) ?>';
          const barcodeId = '#barcode-<?= $product['id'] ?>';
          const errorId = '#error-<?= $product['id'] ?>';
          
          // Determine the best format based on barcode length
          let format = 'CODE128'; // Default fallback format
          
          if (!barcodeValue || barcodeValue === 'N/A') {
            throw new Error('No barcode available');
          }
          
          const length = barcodeValue.length;
          const isNumeric = /^\d+$/.test(barcodeValue);
          
          if (isNumeric) {
            if (length === 12) {
              format = 'UPC'; // UPC-A
            } else if (length === 13) {
              format = 'EAN13';
            } else if (length === 8) {
              format = 'EAN8';
            } else if (length >= 6 && length <= 8) {
              format = 'UPC'; // Will try UPC-E
            }
          }
          
          // Try to generate barcode
          JsBarcode(barcodeId, barcodeValue, {
            format: format,
            displayValue: true,
            lineColor: "#000",
            width: 2,
            height: 60,
            margin: 10,
            fontSize: 14,
            textMargin: 5,
            valid: function(valid) {
              if (!valid) {
                // If format fails, try CODE128 as fallback
                try {
                  JsBarcode(barcodeId, barcodeValue, {
                    format: 'CODE128',
                    displayValue: true,
                    lineColor: "#000",
                    width: 2,
                    height: 60,
                    margin: 10
                  });
                } catch (e) {
                  document.querySelector(errorId).textContent = 'Invalid barcode: ' + barcodeValue;
                  document.querySelector(errorId).style.display = 'block';
                  document.querySelector(barcodeId).style.display = 'none';
                }
              }
            }
          });
        } catch (error) {
          console.error('Barcode generation error:', error);
          document.querySelector('#error-<?= $product['id'] ?>').textContent = 'Error: ' + error.message;
          document.querySelector('#error-<?= $product['id'] ?>').style.display = 'block';
          document.querySelector('#barcode-<?= $product['id'] ?>').style.display = 'none';
        }
      })();
    </script>
  </div>
<?php endforeach; ?>
</div>

</body>
</html>