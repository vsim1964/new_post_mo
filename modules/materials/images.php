<?php
declare(strict_types=1);

function image_path(string $name): ?string
{
    if (!preg_match('/\A[a-f0-9]{32}\.(jpg|png|webp|gif)\z/D', $name)) {
        return null;
    }
    return CMS_ROOT . '/uploads/' . $name;
}

function save_image(array $file,bool $original=false): ?string
{
    $image=image_uploaded_raster($file);
    if($image===null){return null;}
    $options=image_optimization_settings(site_settings());
    if($original){$options['enabled']=false;}
    $result=image_optimized_raster($image,$options);
    $types=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'];
    $name=bin2hex(random_bytes(16)).'.'.$types[$result['mime']];
    $path=image_path($name);
    $stream=@fopen($path,'xb');
    if(!$stream){throw new InvalidArgumentException('Не удалось сохранить изображение. Проверьте папку uploads.');}
    try{
        if(fwrite($stream,$result['raw'])!==strlen($result['raw'])){throw new InvalidArgumentException('Не удалось записать изображение.');}
    }catch(Throwable $error){fclose($stream);@unlink($path);throw $error;}
    fclose($stream);
    return $name;
}

function remove_image(?string $name): void
{
    $path = $name === null ? null : image_path($name);
    if($path&&is_file($path)&&function_exists('installed')&&installed()){
        // Images adopted by a reusable block must not disappear when an old owner is edited.
        try{
            if(materials_ready()){
                $q=database()->prepare("SELECT 1 FROM cms_blocks WHERE kind='image_block' AND body=? LIMIT 1");$q->execute([$name]);
                if($q->fetchColumn()){return;}
            }
        }catch(Throwable $e){error_log('CMS: could not verify image references');return;}
    }
    if ($path && is_file($path) && !@unlink($path)) {
        error_log('CMS: could not remove unused image');
    }
}

function material_sidebar_image(int $id): ?string
{
    if(!$id){return null;}
    $q=database()->prepare('SELECT image_name FROM cms_material_sidebar WHERE material_id=?');
    $q->execute([$id]);$name=$q->fetchColumn();
    return $name===false?null:(string)$name;
}
function material_sidebar_save(PDO $pdo,int $id,?string $name): void
{
    if($name===null){$pdo->prepare('DELETE FROM cms_material_sidebar WHERE material_id=?')->execute([$id]);return;}
    if(!image_path($name)){throw new InvalidArgumentException('Недопустимое боковое изображение.');}
    $pdo->prepare('INSERT INTO cms_material_sidebar(material_id,image_name) VALUES(?,?) ON DUPLICATE KEY UPDATE image_name=VALUES(image_name)')->execute([$id,$name]);
}
