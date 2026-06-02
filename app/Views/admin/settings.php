<div class="admin-content">
    <div class="admin-card" style="max-width:720px;">
        <div class="admin-card-header">
            <h2><i class="fa fa-cog" style="color:var(--brand);margin-right:8px;"></i>Mail & App Settings</h2>
        </div>
        <div class="admin-card-body">
            <form method="post" action="<?= route_url('/admin/settings/save') ?>" class="needs-validation" novalidate>
                <?= csrf_field() ?>

                <p class="eyebrow" style="margin-bottom:16px;">Sender Info</p>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label">Mail From Address</label>
                        <input type="email" name="mail_from" value="<?= e($app['mail_from']) ?>"
                               class="form-control" placeholder="noreply@example.com" required>
                        <div class="invalid-feedback">Mail from address is required.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Mail From Name</label>
                        <input name="mail_from_name" value="<?= e($app['mail_from_name']) ?>"
                               class="form-control" placeholder="Trade Marketplace" required>
                        <div class="invalid-feedback">Mail from name is required.</div>
                    </div>
                </div>

                <div style="height:1px;background:var(--line);margin:4px 0 24px;"></div>
                <p class="eyebrow" style="margin-bottom:16px;">SMTP Configuration</p>

                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label">Driver</label>
                        <select name="driver" class="form-select">
                            <option value="smtp" <?= $mail['driver'] === 'smtp' ? 'selected' : '' ?>>SMTP</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">SMTP Host</label>
                        <input name="host" value="<?= e($mail['host']) ?>" class="form-control" placeholder="smtp.gmail.com">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">SMTP Port</label>
                        <input name="port" value="<?= e((string)$mail['port']) ?>" class="form-control" placeholder="587">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">SMTP Username</label>
                        <input name="username" value="<?= e($mail['username']) ?>" class="form-control" placeholder="you@gmail.com">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">SMTP Password</label>
                        <div style="position:relative;">
                            <input type="password" name="password" id="smtpPass" value="<?= e($mail['password']) ?>" class="form-control">
                            <button type="button"
                                    onclick="var i=document.getElementById('smtpPass');i.type=i.type==='password'?'text':'password';"
                                    style="position:absolute;right:12px;top:50%;transform:translateY(-50%);border:none;background:none;color:var(--muted);cursor:pointer;">
                                <i class="fa fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Encryption</label>
                        <input name="encryption" value="<?= e($mail['encryption']) ?>" class="form-control" placeholder="tls">
                    </div>
                </div>

                <button class="btn btn-brand" type="submit">
                    <i class="fa fa-save"></i> Save Settings
                </button>
            </form>
        </div>
    </div>
</div>
