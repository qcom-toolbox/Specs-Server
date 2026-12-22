<?php
require __DIR__ . '/lib/page.php';
page_start('Add your computer - Specs', 'upload.php');
?>
<h1>Add your computer</h1>
<?php if (isset($_GET['error']) && is_string($_GET['error'])): ?>
    <p class="notice problem" role="alert">That file was not added. <?= h(substr($_GET['error'], 0, 200)) ?>.</p>
<?php endif; ?>
<div class="columns">
    <section class="panel">
        <h2>From the app</h2>
        <p>In Specs, open <b>File → Validate</b>, choose <b>Send to a URL</b> and paste this address:</p>
        <p class="copy"><code id="receiver">receiver.php</code> <button type="button" id="copy">Copy</button></p>
        <p class="quiet">No account needed. Any version of Specs works; newer ones send more details.</p>
    </section>
    <section class="panel">
        <h2>From a file</h2>
        <p>Choose <b>Save to a JSON file</b> in Specs, then send the file here.</p>
        <form action="receiver.php" method="post" enctype="multipart/form-data">
            <label for="jsonFile">JSON file</label>
            <input type="file" name="jsonFile" id="jsonFile" accept=".json,application/json" required>
            <button type="submit">Add</button>
        </form>
    </section>
</div>
<p class="quiet">Everything you add is public. Serial numbers, network addresses and the computer's network name are never kept.</p>
<?php page_end();
