<?php require __DIR__ . '/partials/shell-top.php'; ?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1">Minhas contas</h1>
        <p class="text-secondary mb-0">Cada conta mantém seus dados financeiros separados.</p>
    </div>
</div>

<div class="row g-3">
    <?php foreach ($tenants as $item): ?>
        <div class="col-12 col-lg-6">
            <div class="content-surface p-3 h-100">
                <div class="d-flex justify-content-between align-items-start gap-3">
                    <div>
                        <h2 class="h5 mb-1"><?= e($item['name']) ?></h2>
                        <div class="text-secondary small">Papel: <?= e(ucfirst($item['role'])) ?></div>
                    </div>
                    <?php if ((int) $item['id'] === (int) ($tenant['id'] ?? 0)): ?>
                        <span class="badge text-bg-success">Conta atual</span>
                    <?php else: ?>
                        <form method="post" action="/admin/tenants/<?= e($item['uuid']) ?>/switch">
                            <?= \App\Core\Csrf::field() ?>
                            <button class="btn btn-outline-primary btn-sm" type="submit">Acessar</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="content-surface p-3 p-md-4 mt-4">
    <h2 class="h5 mb-3">Criar outra conta</h2>
    <p class="text-secondary">Use uma conta para suas finanças pessoais e outra para cada empresa ou atividade que deseja controlar separadamente.</p>
    <form method="post" action="/admin/tenants">
        <?= \App\Core\Csrf::field() ?>
        <div class="mb-3">
            <label class="form-label" for="name">Nome da nova conta</label>
            <input class="form-control" id="name" name="name" maxlength="160" required placeholder="Ex.: Minha empresa">
        </div>
        <button class="btn btn-primary" type="submit">Criar conta</button>
    </form>
</div>
<?php require __DIR__ . '/partials/shell-bottom.php'; ?>
</body>
</html>
