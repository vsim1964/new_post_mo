<?php
declare(strict_types=1);
require __DIR__.'/../core/bootstrap.php';
require_installation();
try{
 require_permission('manage_types');if(!materials_ready()){redirect('admin/');}
 $id=material_id($_GET['id']??'');$type=content_type($id);if(!$type){not_found();}$fields=content_fields($id);$kinds=field_types();
}catch(Throwable $error){unavailable($error);}
page_start('Поля типа',true);
?>
<div class="admin-header"><div><p><a href="<?= e(url('admin/types.php')) ?>">Типы материалов</a></p><h1>Поля: <?= e($type['label']) ?></h1></div><a class="button" href="<?= e(url('admin/field-edit.php?type='.$id)) ?>">Добавить поле</a></div>
<p><a href="<?= e(url('admin/type-taxonomy.php?id='.$id)) ?>">Настроить словари этого типа</a></p>
<?php if(isset($_GET['saved'])): ?><p class="notice">Изменения сохранены.</p><?php endif; ?>
<section class="panel"><h2>Основные поля</h2><p>Заголовок, текст, дата, основное изображение, изображение правой колонки и статус. Заголовок и дата обязательны; текст можно оставить пустым. Основные поля общие для всех типов. Дата и название типа на странице материала по умолчанию скрыты.</p><p><a href="<?= e(url('admin/type-edit.php?id='.$id)) ?>">Настроить отображение страницы материала</a></p></section>
<section class="panel"><h2>Дополнительные поля</h2>
<?php if(!$fields): ?><p>Дополнительных полей пока нет.</p><?php else: ?>
<?php $bulkForm=bulk_toolbar('fields',$id); ?><div class="table-wrap"><table><thead><tr><?php bulk_header($bulkForm); ?><th>Название</th><th>Системное имя</th><th>Вид</th><th>Обязательное</th><th>На сайте</th><th>Порядок</th><th>Действия</th></tr></thead><tbody>
<?php foreach($fields as $field): ?><tr><?php bulk_checkbox($bulkForm,(int)$field['id'],$field['label'],true); ?><td><?= e($field['label']) ?></td><td><code><?= e($field['machine_name']) ?></code></td><td><?= e($kinds[$field['field_type']]??$field['field_type']) ?></td><td><?= $field['required_flag']?'Да':'Нет' ?></td><td><?= $field['public_flag']?'Да':'Нет' ?></td><td><?= e($field['weight']) ?></td><td class="actions"><a href="<?= e(url('admin/field-edit.php?type='.$id.'&id='.$field['id'])) ?>">Изменить</a><a href="<?= e(url('admin/field-delete.php?type='.$id.'&id='.$field['id'])) ?>">Удалить</a></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></section>
<?php page_end(); ?>
