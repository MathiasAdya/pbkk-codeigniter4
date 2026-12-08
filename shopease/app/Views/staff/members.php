<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<section class="section">
    <div class="container-xl">
        <div class="section__head">
            <div>
                <p class="kicker mono">§ Dapur · Admin</p>
                <h1 class="section__title">Buku <em>anggota.</em></h1>
            </div>
            <div class="chips mono">
                <a href="<?= base_url('dapur/anggota') ?>" class="<?= $filter ? '' : 'is-active' ?>">Semua</a>
                <?php foreach (\App\Models\UserModel::ROLES as $r): ?>
                    <a href="<?= base_url('dapur/anggota?peran=' . $r) ?>" class="<?= $filter === $r ? 'is-active' : '' ?>"><?= role_label($r) ?></a>
                <?php endforeach; ?>
            </div>
        </div>

        <?= view('partials/dapur_nav', ['sub' => $sub]) ?>

        <div class="ledger-wrap">
            <table class="ledger mono">
                <thead><tr><th>No. Kartu</th><th>Nama</th><th>Email</th><th>Peran</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($members as $m): ?>
                    <tr class="<?= $m['is_active'] ? '' : 'is-frozen' ?>">
                        <td><?= esc(member_no($m)) ?></td>
                        <td><?= esc($m['name']) ?></td>
                        <td><?= esc($m['email']) ?></td>
                        <td><i class="role role--<?= esc($m['role']) ?>"><?= esc(role_label($m['role'])) ?></i></td>
                        <td><?= $m['is_active'] ? 'Aktif' : 'Dibekukan' ?></td>
                        <td class="text-end">
                            <?php if ((int) $m['id'] !== current_user()['id']): ?>
                                <form action="<?= base_url('dapur/anggota/' . $m['id'] . '/saklar') ?>" method="post">
                                    <?= csrf_field() ?>
                                    <button class="ledger__btn" type="submit"><?= $m['is_active'] ? 'Bekukan' : 'Aktifkan' ?></button>
                                </form>
                            <?php else: ?>
                                <span class="small opacity-50">(Anda)</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
