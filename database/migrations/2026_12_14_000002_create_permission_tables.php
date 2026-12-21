<?php
use Illuminate\Database\Migrations\Migration;use Illuminate\Database\Schema\Blueprint;use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::create('permissions',function(Blueprint $t):void{$t->bigIncrements('id');$t->string('name');$t->string('guard_name');$t->timestamps();$t->unique(['name','guard_name'],'permissions_name_guard_unique');});
  Schema::create('roles',function(Blueprint $t):void{$t->bigIncrements('id');$t->string('name');$t->string('guard_name');$t->timestamps();$t->unique(['name','guard_name'],'roles_name_guard_unique');});
  Schema::create('model_has_permissions',function(Blueprint $t):void{$t->unsignedBigInteger('permission_id');$t->string('model_type');$t->unsignedBigInteger('model_id');$t->index(['model_id','model_type'],'model_perm_model_index');$t->primary(['permission_id','model_id','model_type'],'model_perm_primary');$t->foreign('permission_id','model_perm_permission_fk')->references('id')->on('permissions')->onDelete('cascade');});
  Schema::create('model_has_roles',function(Blueprint $t):void{$t->unsignedBigInteger('role_id');$t->string('model_type');$t->unsignedBigInteger('model_id');$t->index(['model_id','model_type'],'model_role_model_index');$t->primary(['role_id','model_id','model_type'],'model_role_primary');$t->foreign('role_id','model_role_role_fk')->references('id')->on('roles')->onDelete('cascade');});
  Schema::create('role_has_permissions',function(Blueprint $t):void{$t->unsignedBigInteger('permission_id');$t->unsignedBigInteger('role_id');$t->primary(['permission_id','role_id'],'role_perm_primary');$t->foreign('permission_id','role_perm_permission_fk')->references('id')->on('permissions')->onDelete('cascade');$t->foreign('role_id','role_fk')->references('id')->on('roles')->onDelete('cascade');});
 }
 public function down():void{Schema::dropIfExists('role_has_permissions');Schema::dropIfExists('model_has_roles');Schema::dropIfExists('model_has_permissions');Schema::dropIfExists('roles');Schema::dropIfExists('permissions');}
};
