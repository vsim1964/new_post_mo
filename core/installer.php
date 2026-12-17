<?php
declare(strict_types=1);

function install_cms(array $db, string $site, string $username, string $password): void
{
    if (strlen($site) < 1 || strlen($site) > 255) {
        throw new InvalidArgumentException('Введите название сайта (до 255 байт).');
    }
    if (!preg_match('/\A[A-Za-z0-9_.-]{3,64}\z/D', $username)) {
        throw new InvalidArgumentException('Имя администратора: от 3 до 64 латинских букв, цифр, точек, дефисов или подчёркиваний.');
    }
    if (strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0")) {
        throw new InvalidArgumentException('Пароль администратора должен содержать от 12 до 72 байт.');
    }
    if (!valid_database_name($db['name'])) {
        throw new InvalidArgumentException('Имя базы: от 1 до 64 латинских букв, цифр или подчёркиваний.');
    }
    if(!storage_protected_directory(CMS_ROOT.'/site/config')||!storage_protected_directory(storage_upload_directory(CMS_ROOT))||!is_writable(storage_upload_directory(CMS_ROOT))){
        throw new RuntimeException('Проверьте защищённые каталоги site/config и site/uploads.');
    }
    $lock = @fopen(CMS_ROOT . '/site/config/.install.lock', 'c');
    if (!$lock) {
        throw new RuntimeException('Нет прав на запись в папку site/config.');
    }
    $pdo = null;
    $created = [];
    $temporary = null;
    try {
        if (!flock($lock, LOCK_EX | LOCK_NB)) {
            throw new RuntimeException('Установка уже выполняется. Повторите попытку позже.');
        }
        clearstatcache();
        if (installed()) {
            throw new RuntimeException('CMS уже установлена.');
        }

        try {
            $pdo = connect_database($db);
        } catch (PDOException $error) {
            if ((int) ($error->errorInfo[1] ?? 0) !== 1049) {
                throw $error;
            }
            $server = connect_database($db, false);
            $server->exec('CREATE DATABASE IF NOT EXISTS `' . $db['name'] . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            $pdo = connect_database($db);
        }

        $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        foreach ($tables as $table) {
            if (str_starts_with(strtolower($table), 'cms_')) {
                throw new RuntimeException('В базе уже есть таблицы CMS. Выберите новую базу данных. Существующие таблицы не изменены.');
            }
        }

        $sql = file_get_contents(CMS_ROOT . '/database/migrations/001_initial.sql');
        if ($sql === false) {
            throw new RuntimeException('Не найден файл начальной схемы.');
        }
        $second = file_get_contents(CMS_ROOT . '/database/migrations/002_materials.sql');
        if ($second === false) {
            throw new RuntimeException('Не найден файл схемы материалов.');
        }
        $third = file_get_contents(CMS_ROOT . '/database/migrations/003_content_types.sql');
        if ($third === false) { throw new RuntimeException('Не найден файл схемы типов.'); }
        $fourth = file_get_contents(CMS_ROOT . '/database/migrations/004_taxonomy.sql');
        if ($fourth === false) { throw new RuntimeException('Не найден файл схемы таксономии.'); }
        $fifth = file_get_contents(CMS_ROOT . '/database/migrations/005_views.sql');
        if ($fifth === false) { throw new RuntimeException('Не найден файл схемы представлений.'); }
        $sixth = file_get_contents(CMS_ROOT . '/database/migrations/006_references.sql');
        if ($sixth === false) { throw new RuntimeException('Не найден файл схемы связей.'); }
        $seventh = file_get_contents(CMS_ROOT . '/database/migrations/007_blocks.sql');
        if ($seventh === false) { throw new RuntimeException('Не найден файл схемы блоков.'); }
        $eighth = file_get_contents(CMS_ROOT . '/database/migrations/008_themes.sql');
        if ($eighth === false) { throw new RuntimeException('Не найден файл схемы тем.'); }
        $ninth = file_get_contents(CMS_ROOT . '/database/migrations/009_users.sql');
        if ($ninth === false) { throw new RuntimeException('Не найден файл схемы пользователей.'); }
        $tenth=file_get_contents(CMS_ROOT.'/database/migrations/010_site.sql');
        if($tenth===false){throw new RuntimeException('Не найдена схема навигации.');}
        $eleventh=file_get_contents(CMS_ROOT.'/database/migrations/011_rich_editor.sql');
        if($eleventh===false){throw new RuntimeException('Не найдена схема редактора.');}
        $thirteenth=file_get_contents(CMS_ROOT.'/database/migrations/013_material_keys.sql');
        if($thirteenth===false){throw new RuntimeException('Не найдена схема ключей материалов.');}
        $fourteenth=file_get_contents(CMS_ROOT.'/database/migrations/014_material_sidebar.sql');
        if($fourteenth===false){throw new RuntimeException('Не найдена схема боковых изображений.');}
        $fifteenth=file_get_contents(CMS_ROOT.'/database/migrations/015_material_views.sql');
        if($fifteenth===false){throw new RuntimeException('Не найдена схема счётчиков просмотров.');}
        $nineteenth=file_get_contents(CMS_ROOT.'/database/migrations/019_material_type_history.sql');
        if($nineteenth===false){throw new RuntimeException('Не найдена схема архива типов материалов.');}
        $twentieth=file_get_contents(CMS_ROOT.'/database/migrations/020_block_placements.sql');
        if($twentieth===false){throw new RuntimeException('Не найдена схема размещений блоков.');}
        $sql .= "\n" . $second . "\n" . $third . "\n" . $fourth . "\n" . $fifth . "\n" . $sixth . "\n" . $seventh . "\n" . $eighth . "\n" . $ninth . "\n" . $tenth . "\n" . $eleventh . "\n" . $thirteenth . "\n" . $fourteenth . "\n" . $fifteenth . "\n" . $nineteenth . "\n" . $twentieth;
        foreach (explode(';', $sql) as $statement) {
            $statement = trim($statement);
            if ($statement === '') {
                continue;
            }
            if (!preg_match('/\ACREATE TABLE (?:IF NOT EXISTS )?(cms_[a-z_]+)\s*\(/i', $statement, $match)) {
                throw new RuntimeException('Некорректная начальная миграция.');
            }
            $pdo->exec($statement);
            $created[] = $match[1];
        }
        apply_sql_file($pdo,'016_material_review.sql');
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO cms_settings (name, value) VALUES (?, ?)')->execute(['site_name', $site]);
        $pdo->prepare('INSERT INTO cms_users (username, password_hash, role) VALUES (?, ?, ?)')->execute([$username, password_hash($password, PASSWORD_DEFAULT), 'administrator']);
        seed_content_types($pdo);
        seed_roles($pdo);
        $pdo->exec('INSERT INTO cms_schema_migrations (version) VALUES (1), (2), (3), (4), (5), (6), (7), (8), (9), (10), (11), (12), (13), (14), (15), (16), (17), (18), (19), (20), (21)');
        $pdo->commit();

        $data = "<?php\ndeclare(strict_types=1);\nreturn " . var_export(['database' => $db], true) . ";\n";
        $temporary = CMS_CONFIG . '.' . bin2hex(random_bytes(8)) . '.tmp';
        if (file_put_contents($temporary, $data, LOCK_EX) !== strlen($data)) {
            throw new RuntimeException('Не удалось записать локальную конфигурацию.');
        }
        @chmod($temporary, 0600);
        if (!rename($temporary, CMS_CONFIG)) {
            throw new RuntimeException('Не удалось сохранить локальную конфигурацию.');
        }
        $temporary = null;
    } catch (Throwable $error) {
        if ($pdo) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            foreach (array_reverse($created) as $table) {
                try {
                    $pdo->exec('DROP TABLE `' . $table . '`');
                } catch (Throwable $cleanupError) {
                    error_log('CMS installation cleanup: ' . get_class($cleanupError));
                }
            }
        }
        throw $error;
    } finally {
        if ($temporary !== null && is_file($temporary)) {
            @unlink($temporary);
        }
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}
