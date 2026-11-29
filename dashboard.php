<?php 
include('app_logic.php');
$totals = $db->query('SELECT (SELECT COALESCE(SUM(ing_quantity), 0) FROM ingredient_stock) AS stock, (SELECT COUNT(*) FROM orders) AS orders, (SELECT COUNT(*) FROM recipe) AS recipes, (SELECT COUNT(*) FROM menu) AS menus')->fetch_assoc();
include ("includes/header.php");
?>
      <div class="container-fluid">
          <div class="row">
          <?php 
include ("includes/dashboard_left.php");
?>
              <div class="col-lg-9 dashboard-right">
                  <h2>DASHBOARD</h2>
                  <div class="container-fluid">
                      <div class="row">
                      <div class="col-lg-3 dashboard-card1">
                          <p><strong>Ingredient Stock</strong></p>
                          <p>Total Quantity: <?php echo inventory_html($totals['stock']); ?> pieces
                          </p>
                      </div>
                      <div class="col-lg-4 dashboard-card2">
                      <p><strong>Purchase Orders</strong></p>
                          <p>Total Purchase Orders: <?php echo inventory_html($totals['orders']); ?> orders
                      </div>
                      <div class="col-lg-3 dashboard-card3">
                      <p><strong>Recipe</strong></p>
                          <p>Total Recipe: <?php echo inventory_html($totals['recipes']); ?> recipes
                      </div>
                      <div class="col-lg-3 dashboard-card4">
                      <p><strong>Menu Costs</strong></p>
                          <p>Total Menus: <?php echo inventory_html($totals['menus']); ?> menus
                      </div>
                      </div>
                  </div>
              </div>
          </div>
      </div>
      <?php 
include ("includes/footer.php");
?>
    <!-- Optional JavaScript; choose one of the two! -->

    <!-- Option 1: jQuery and Bootstrap Bundle (includes Popper) -->
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.5.1/dist/jquery.slim.min.js" integrity="sha384-DfXdz2htPH0lsSSs5nCTpuj/zy4C+OGpamoFVy38MVBnE+IbbVYUew+OrCXaRkfj" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/js/bootstrap.bundle.min.js" integrity="sha384-fQybjgWLrvvRgtW6bFlB7jaZrFsaBXjsOMm/tB9LTS58ONXgqbR9W8oWht/amnpF" crossorigin="anonymous"></script>

    <!-- Option 2: Separate Popper and Bootstrap JS -->
    <!--
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.5.1/dist/jquery.slim.min.js" integrity="sha384-DfXdz2htPH0lsSSs5nCTpuj/zy4C+OGpamoFVy38MVBnE+IbbVYUew+OrCXaRkfj" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js" integrity="sha384-9/reFTGAW83EW2RDu2S0VKaIzap3H66lZH81PoYlFhbGU+6BZp6G7niu735Sk7lN" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/js/bootstrap.min.js" integrity="sha384-VHvPCCyXqtD5DqJeNxl2dtTyhF78xXNXdkwX1CZeRusQfRKp+tA7hAShOK/B/fQ2" crossorigin="anonymous"></script>
    -->
  </body>
</html>