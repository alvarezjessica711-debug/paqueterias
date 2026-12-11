CREATE TABLE "migrations"(
  "id" integer primary key autoincrement not null,
  "migration" varchar not null,
  "batch" integer not null
);
CREATE TABLE "password_reset_tokens"(
  "email" varchar not null,
  "token" varchar not null,
  "created_at" datetime,
  primary key("email")
);
CREATE TABLE "sessions"(
  "id" varchar not null,
  "user_id" integer,
  "ip_address" varchar,
  "user_agent" text,
  "payload" text not null,
  "last_activity" integer not null,
  primary key("id")
);
CREATE INDEX "sessions_user_id_index" on "sessions"("user_id");
CREATE INDEX "sessions_last_activity_index" on "sessions"("last_activity");
CREATE TABLE "cache"(
  "key" varchar not null,
  "value" text not null,
  "expiration" integer not null,
  primary key("key")
);
CREATE INDEX "cache_expiration_index" on "cache"("expiration");
CREATE TABLE "cache_locks"(
  "key" varchar not null,
  "owner" varchar not null,
  "expiration" integer not null,
  primary key("key")
);
CREATE INDEX "cache_locks_expiration_index" on "cache_locks"("expiration");
CREATE TABLE "jobs"(
  "id" integer primary key autoincrement not null,
  "queue" varchar not null,
  "payload" text not null,
  "attempts" integer not null,
  "reserved_at" integer,
  "available_at" integer not null,
  "created_at" integer not null
);
CREATE INDEX "jobs_queue_index" on "jobs"("queue");
CREATE TABLE "job_batches"(
  "id" varchar not null,
  "name" varchar not null,
  "total_jobs" integer not null,
  "pending_jobs" integer not null,
  "failed_jobs" integer not null,
  "failed_job_ids" text not null,
  "options" text,
  "cancelled_at" integer,
  "created_at" integer not null,
  "finished_at" integer,
  primary key("id")
);
CREATE TABLE "failed_jobs"(
  "id" integer primary key autoincrement not null,
  "uuid" varchar not null,
  "connection" varchar not null,
  "queue" varchar not null,
  "payload" text not null,
  "exception" text not null,
  "failed_at" datetime not null default CURRENT_TIMESTAMP
);
CREATE INDEX "failed_jobs_connection_queue_failed_at_index" on "failed_jobs"(
  "connection",
  "queue",
  "failed_at"
);
CREATE UNIQUE INDEX "failed_jobs_uuid_unique" on "failed_jobs"("uuid");
CREATE TABLE "residentes"(
  "id" integer primary key autoincrement not null,
  "nombre" varchar not null,
  "telefono" varchar,
  "created_at" datetime,
  "updated_at" datetime,
  "correo" varchar,
  "activo" tinyint(1) not null default '1'
);
CREATE TABLE "casas"(
  "id" integer primary key autoincrement not null,
  "created_at" datetime,
  "updated_at" datetime,
  "activo" tinyint(1) not null default '1',
  "codigo" varchar,
  "ubicacion_anterior" text
);
CREATE TABLE "casa_residente"(
  "id" integer primary key autoincrement not null,
  "casa_id" integer not null,
  "residente_id" integer not null,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("casa_id") references "casas"("id") on delete cascade,
  foreign key("residente_id") references "residentes"("id") on delete cascade
);
CREATE UNIQUE INDEX "casa_residente_casa_id_residente_id_unique" on "casa_residente"(
  "casa_id",
  "residente_id"
);
CREATE TABLE "mensajerias"(
  "id" integer primary key autoincrement not null,
  "nombre" varchar not null,
  "tipo_servicio" varchar,
  "linea_atencion" varchar,
  "email" varchar,
  "sitio_web" varchar,
  "created_at" datetime,
  "updated_at" datetime
);
CREATE UNIQUE INDEX "mensajerias_nombre_unique" on "mensajerias"("nombre");
CREATE TABLE "users"(
  "id" integer primary key autoincrement not null,
  "name" varchar not null,
  "email" varchar not null,
  "email_verified_at" datetime,
  "password" varchar not null,
  "remember_token" varchar,
  "created_at" datetime,
  "updated_at" datetime,
  "rol" varchar not null default('vigilante'),
  "residente_id" integer,
  "activo" tinyint(1) not null default '1',
  foreign key("residente_id") references "residentes"("id") on delete set null
);
CREATE UNIQUE INDEX "users_email_unique" on "users"("email");
CREATE TABLE "autorizaciones_retiro"(
  "id" integer primary key autoincrement not null,
  "paquete_id" integer not null,
  "residente_id" integer not null,
  "nombre_autorizado" varchar not null,
  "documento_autorizado" varchar not null,
  "relacion" varchar not null,
  "observacion" text,
  "estado" varchar not null default 'Activa',
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("paquete_id") references "paquetes"("id") on delete cascade,
  foreign key("residente_id") references "residentes"("id") on delete cascade
);
CREATE INDEX "autorizaciones_retiro_paquete_id_estado_index" on "autorizaciones_retiro"(
  "paquete_id",
  "estado"
);
CREATE TABLE "paquete_auditorias"(
  "id" integer primary key autoincrement not null,
  "paquete_id" integer not null,
  "user_id" integer,
  "accion" varchar not null,
  "campo" varchar,
  "valor_anterior" text,
  "valor_nuevo" text,
  "created_at" datetime not null default CURRENT_TIMESTAMP,
  foreign key("paquete_id") references "paquetes"("id") on delete restrict,
  foreign key("user_id") references "users"("id") on delete set null
);
CREATE INDEX "paquete_auditorias_paquete_id_created_at_index" on "paquete_auditorias"(
  "paquete_id",
  "created_at"
);
CREATE UNIQUE INDEX "casas_codigo_unique" on "casas"("codigo");
CREATE TABLE "paquetes"(
  "id" integer primary key autoincrement not null,
  "empresa" varchar not null,
  "detalles" text,
  "estado" varchar not null default('Pendiente'),
  "created_at" datetime,
  "updated_at" datetime,
  "residente_id" integer,
  "casa_id" integer,
  "foto" varchar,
  "entregado_por" integer,
  "fecha_entrega" datetime,
  "recibido_por" varchar,
  "destinatario" varchar,
  "direccion" varchar,
  "codigo_entrega" varchar,
  "codigo_entrega_validado_por" integer,
  "codigo_entrega_validado_at" datetime,
  "codigo_entrega_usado_en" datetime,
  "codigo_entrega_whatsapp_aceptado_at" datetime,
  foreign key("entregado_por") references users("id") on delete set null on update no action,
  foreign key("residente_id") references residentes("id") on delete set null on update no action,
  foreign key("casa_id") references casas("id") on delete set null on update no action,
  foreign key("codigo_entrega_validado_por") references "users"("id") on delete set null
);
CREATE UNIQUE INDEX "paquetes_codigo_entrega_unique" on "paquetes"(
  "codigo_entrega"
);

INSERT INTO migrations VALUES(1,'0001_01_01_000000_create_users_table',1);
INSERT INTO migrations VALUES(2,'0001_01_01_000001_create_cache_table',1);
INSERT INTO migrations VALUES(3,'0001_01_01_000002_create_jobs_table',1);
INSERT INTO migrations VALUES(4,'2026_09_01_171832_create_paquetes_table',2);
INSERT INTO migrations VALUES(5,'2026_09_01_192129_create_residentes_table',3);
INSERT INTO migrations VALUES(6,'2026_09_01_192130_add_residente_id_to_paquetes_table',3);
INSERT INTO migrations VALUES(7,'2026_09_01_201340_create_apartamentos_table',4);
INSERT INTO migrations VALUES(8,'2026_09_01_201341_create_apartamento_residente_table',4);
INSERT INTO migrations VALUES(9,'2026_09_01_201342_add_apartamento_id_to_paquetes_table',4);
INSERT INTO migrations VALUES(10,'2026_09_01_201343_refactor_residentes_for_multiple_apartamentos',4);
INSERT INTO migrations VALUES(11,'2026_09_01_201851_remove_legacy_location_from_paquetes_table',5);
INSERT INTO migrations VALUES(12,'2026_09_01_224856_create_mensajerias_table',6);
INSERT INTO migrations VALUES(13,'2026_09_01_230221_remove_estado_from_mensajerias_table',7);
INSERT INTO migrations VALUES(14,'2026_09_02_000000_add_rol_to_users_table',8);
INSERT INTO migrations VALUES(15,'2026_09_02_010000_add_residente_id_to_users_table',9);
INSERT INTO migrations VALUES(16,'2026_09_02_160149_add_guia_and_foto_to_paquetes_table',10);
INSERT INTO migrations VALUES(17,'2026_09_02_161248_add_delivery_traceability_to_paquetes_table',11);
INSERT INTO migrations VALUES(18,'2026_09_02_161836_create_autorizacion_retiros_table',12);
INSERT INTO migrations VALUES(19,'2026_09_02_163411_add_activo_to_users_residentes_and_apartamentos_tables',13);
INSERT INTO migrations VALUES(20,'2026_10_22_000000_add_recipient_and_address_to_paquetes_table',14);
INSERT INTO migrations VALUES(21,'2026_10_23_000000_create_paquete_auditorias_table',15);
INSERT INTO migrations VALUES(22,'2026_10_23_010000_replace_house_tower_and_number_with_code',16);
INSERT INTO migrations VALUES(23,'2026_10_23_020000_seed_initial_house_catalogue',17);
INSERT INTO migrations VALUES(24,'2026_10_26_000000_replace_package_signature_with_delivery_code',18);
INSERT INTO migrations VALUES(25,'2026_10_28_000000_rename_apartments_to_houses',19);
