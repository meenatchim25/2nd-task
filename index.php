<?php
require 'db.php';

// handle new transaction
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    $type = $_POST['type'] ?? 'expense';
    $amount = floatval($_POST['amount'] ?? 0);
    $category = $_POST['category'] ?? '';
    $description = $_POST['description'] ?? '';
    $date = $_POST['date'] ?? date('Y-m-d');

    if ($amount > 0 && $category != '') {
        $stmt = $conn->prepare("INSERT INTO transactions (type, amount, category, description, date) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sdsss", $type, $amount, $category, $description, $date);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: index.php");
    exit;
}

// handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM transactions WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header("Location: index.php");
    exit;
}

// fetch all transactions
$result = $conn->query("SELECT * FROM transactions ORDER BY date DESC, id DESC");

// compute totals
$totalIncome = 0;
$totalExpense = 0;
$rows = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
        if ($row['type'] === 'income') {
            $totalIncome += $row['amount'];
        } else {
            $totalExpense += $row['amount'];
        }
    }
}
$balance = $totalIncome - $totalExpense;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Simple Finance Dashboard</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        h1 { text-align: center; }
        .container { max-width: 900px; margin: 0 auto; }
        .card-container { display: flex; gap: 1rem; margin-bottom: 1rem; }
        .card { flex: 1; padding: 10px; border-radius: 5px; color: #fff; }
        .income-card { background: #4caf50; }
        .expense-card { background: #f44336; }
        .balance-card { background: #2196f3; }
        form { display: flex; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 1rem; }
        form input, form select { padding: 5px; }
        form button { padding: 5px 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
        table, th, td { border: 1px solid #ccc; }
        th, td { padding: 6px; text-align: left; }
        .income-row { background: #e8f5e9; }
        .expense-row { background: #ffebee; }
        .right { text-align: right; }
        .delete-link { color: #f44336; text-decoration: none; }
        .chart-container { margin-top: 20px; }
    </style>
</head>
<body>
<div class="container">
    <h1>Simple Finance Dashboard</h1>

    <!-- Summary cards -->
    <div class="card-container">
        <div class="card income-card">
            <h3>Income</h3>
            <p>₹<?php echo number_format($totalIncome, 2); ?></p>
        </div>
        <div class="card expense-card">
            <h3>Expenses</h3>
            <p>₹<?php echo number_format($totalExpense, 2); ?></p>
        </div>
        <div class="card balance-card">
            <h3>Balance</h3>
            <p>₹<?php echo number_format($balance, 2); ?></p>
        </div>
    </div>

    <!-- Add transaction form -->
    <form method="post">
        <select name="type">
            <option value="income">Income</option>
            <option value="expense" selected>Expense</option>
        </select>
        <input type="number" step="0.01" name="amount" placeholder="Amount" required>
        <input type="text" name="category" placeholder="Category" required>
        <input type="text" name="description" placeholder="Description (optional)">
        <input type="date" name="date" value="<?php echo date('Y-m-d'); ?>" required>
        <button type="submit" name="add">Add</button>
    </form>

    <!-- Simple "chart" by category using JS (text only) -->
    <div class="chart-container">
        <h3>Expenses by Category (Total)</h3>
        <div id="categoryChart"></div>
    </div>

    <!-- Transactions table -->
    <h3>All Transactions</h3>
    <table>
        <thead>
        <tr>
            <th>Type</th>
            <th class="right">Amount</th>
            <th>Category</th>
            <th>Description</th>
            <th>Date</th>
            <th>Action</th>
        </tr>
        </thead>
        <tbody id="txBody">
        <?php foreach ($rows as $r): ?>
            <tr class="<?php echo $r['type'] === 'income' ? 'income-row' : 'expense-row'; ?>">
                <td><?php echo htmlspecialchars($r['type']); ?></td>
                <td class="right"><?php echo number_format($r['amount'], 2); ?></td>
                <td><?php echo htmlspecialchars($r['category']); ?></td>
                <td><?php echo htmlspecialchars($r['description']); ?></td>
                <td><?php echo htmlspecialchars($r['date']); ?></td>
                <td>
                    <a class="delete-link"
                       href="?delete=<?php echo $r['id']; ?>"
                       onclick="return confirm('Delete this record?');">Delete</a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script>
// simple JS category summary for expenses
const rows = <?php echo json_encode($rows); ?>;
const categoryTotals = {};
rows.forEach(r => {
    if (r.type === 'expense') {
        if (!categoryTotals[r.category]) categoryTotals[r.category] = 0;
        categoryTotals[r.category] += parseFloat(r.amount);
    }
});

const container = document.getElementById('categoryChart');
const entries = Object.entries(categoryTotals);
if (entries.length === 0) {
    container.innerText = "No expense data yet.";
} else {
    entries.forEach(([cat, total]) => {
        const div = document.createElement('div');
        div.textContent = cat + " : ₹" + total.toFixed(2);
        container.appendChild(div);
    });
}
</script>
</body>
</html>
