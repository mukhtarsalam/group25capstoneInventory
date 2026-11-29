<nav class="col-lg-3 dashboard-left" aria-label="Inventory">
    <p>Signed in as <?php echo inventory_html($_SESSION['fullname'] ?? $_SESSION['username']); ?></p>
    <ul>
        <li><a href="dashboard.php">Dashboard</a></li>
        <li><a href="ingredient_stock.php">Ingredient stock</a></li>
        <li><a href="create_ingredients.php">Add ingredient</a></li>
        <li><a href="menu.php">Menus</a></li>
        <li><a href="create_menu.php">Create menu</a></li>
        <li><a href="create_menu_cat.php">Create category</a></li>
        <li><a href="all_recipe.php">Recipes</a></li>
        <li><a href="create_recipe.php">Create recipe</a></li>
        <li><a href="purchase_orders.php">Purchase orders</a></li>
        <li><a href="pending_orders.php">Pending orders</a></li>
    </ul>
    <form method="post" action="logout.php">
        <input type="hidden" name="csrf_token" value="<?php echo inventory_html(inventory_csrf_token()); ?>">
        <button type="submit">Sign out</button>
    </form>
</nav>
