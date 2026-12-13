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
CREATE TABLE "cache_locks"(
  "key" varchar not null,
  "owner" varchar not null,
  "expiration" integer not null,
  primary key("key")
);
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
  "connection" text not null,
  "queue" text not null,
  "payload" text not null,
  "exception" text not null,
  "failed_at" datetime not null default CURRENT_TIMESTAMP
);
CREATE UNIQUE INDEX "failed_jobs_uuid_unique" on "failed_jobs"("uuid");
CREATE TABLE "categories"(
  "id" integer primary key autoincrement not null,
  "name" varchar not null,
  "is_active" tinyint(1) not null default '1',
  "date_added" datetime not null default CURRENT_TIMESTAMP,
  "created_at" datetime,
  "updated_at" datetime
);
CREATE TABLE "books"(
  "id" integer primary key autoincrement not null,
  "name" varchar not null,
  "isbn" varchar not null,
  "author" varchar not null,
  "category_id" integer not null,
  "is_active" tinyint(1) not null default '1',
  "date_added" datetime not null default CURRENT_TIMESTAMP,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "copies" integer not null default '1',
  foreign key("category_id") references "categories"("id")
);
CREATE UNIQUE INDEX "books_isbn_unique" on "books"("isbn");
CREATE TABLE "transaction"(
  "id" integer primary key autoincrement not null,
  "txn_no" varchar not null,
  "book_id" integer not null,
  "student_id" integer not null,
  "by" varchar not null,
  "date_borrowed" datetime not null,
  "due_date" date not null,
  "created_at" datetime,
  "updated_at" datetime,
  "date_added" datetime not null default(CURRENT_TIMESTAMP),
  "return_date" datetime,
  foreign key("book_id") references "books"("id") on delete restrict,
  foreign key("student_id") references "students"("id") on delete restrict
);
CREATE TABLE "users"(
  "id" integer primary key autoincrement not null,
  "email" varchar not null,
  "email_verified_at" datetime,
  "password" varchar not null,
  "role" varchar not null default('student'),
  "remember_token" varchar,
  "created_at" datetime,
  "updated_at" datetime,
  "student_id" varchar,
  "course" varchar,
  "year_level" integer,
  "lastname" varchar,
  "firstname" varchar,
  "middlename" varchar
);
CREATE UNIQUE INDEX "users_email_unique" on "users"("email");
CREATE TABLE "students"(
  "id" integer primary key autoincrement not null,
  "user_id" integer not null,
  "student_id" varchar not null,
  "lastname" varchar not null,
  "firstname" varchar not null,
  "middlename" varchar,
  "email" varchar not null,
  "course" varchar,
  "year_level" integer,
  "created_at" datetime,
  "updated_at" datetime,
  "document_path" varchar,
  "document_name" varchar,
  "document_mime" varchar,
  "document_size" integer,
  "verification_status" varchar not null default 'verified',
  "verified_at" datetime,
  "verified_by" integer,
  "verification_note" varchar,
  foreign key("user_id") references users("id") on delete restrict on update no action
);
CREATE UNIQUE INDEX "students_email_unique" on "students"("email");
CREATE UNIQUE INDEX "students_student_id_unique" on "students"("student_id");
CREATE TABLE "reservations"(
  "id" integer primary key autoincrement not null,
  "res_no" varchar not null,
  "student_id" integer not null,
  "book_id" integer not null,
  "loan_length" integer not null,
  "custom_days" integer,
  "pickup_at" datetime not null,
  "qr_token" varchar not null,
  "status" varchar check("status" in('pending', 'completed', 'cancelled', 'expired')) not null default 'pending',
  "completed_by" integer,
  "completed_transaction_id" integer,
  "expires_at" datetime not null,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("student_id") references "students"("id") on delete cascade,
  foreign key("book_id") references "books"("id") on delete cascade,
  foreign key("completed_by") references "users"("id") on delete set null,
  foreign key("completed_transaction_id") references "transaction"("id") on delete set null
);
CREATE INDEX "reservations_student_id_status_index" on "reservations"(
  "student_id",
  "status"
);
CREATE INDEX "reservations_book_id_status_index" on "reservations"(
  "book_id",
  "status"
);
CREATE INDEX "reservations_status_expires_at_index" on "reservations"(
  "status",
  "expires_at"
);
CREATE UNIQUE INDEX "reservations_res_no_unique" on "reservations"("res_no");
CREATE UNIQUE INDEX "reservations_qr_token_unique" on "reservations"(
  "qr_token"
);

INSERT INTO migrations VALUES(1,'0001_01_01_000000_create_users_table',1);
INSERT INTO migrations VALUES(2,'0001_01_01_000001_create_cache_table',1);
INSERT INTO migrations VALUES(3,'0001_01_01_000002_create_jobs_table',1);
INSERT INTO migrations VALUES(4,'2025_11_01_000000_create_categories_table.',1);
INSERT INTO migrations VALUES(5,'2025_11_25_173520_create_books_table',1);
INSERT INTO migrations VALUES(6,'2025_11_25_173608_create_students_table',1);
INSERT INTO migrations VALUES(7,'2025_11_25_173629_create_transaction_table',1);
INSERT INTO migrations VALUES(8,'2025_12_07_183723_rename_category_to_category_id_in_books_table',1);
INSERT INTO migrations VALUES(9,'2025_12_08_043405_add_multiple_columns_to_users',1);
INSERT INTO migrations VALUES(10,'2025_12_08_051341_add_firstname_middlename_lastname_to_users_table',1);
INSERT INTO migrations VALUES(11,'2025_12_08_052632_drop_name_column_from_users_table',1);
INSERT INTO migrations VALUES(12,'2025_12_08_081313_modify_student_id_column_in_users_table',1);
INSERT INTO migrations VALUES(13,'2025_12_08_152703_add_date_added_on_transaction_table',1);
INSERT INTO migrations VALUES(14,'2025_12_08_163554_update_student_user_foreign_key_action',1);
INSERT INTO migrations VALUES(15,'2025_12_09_235250_make_course_and_year_level_nullable_in_users_table',1);
INSERT INTO migrations VALUES(16,'2025_12_10_022326_add_soft_deletes_to_books_table',1);
INSERT INTO migrations VALUES(17,'2025_12_10_024914_add_return_date_to_transaction_table',1);
INSERT INTO migrations VALUES(18,'2025_12_10_99999_enforce_book_student_delete_restriction',1);
INSERT INTO migrations VALUES(19,'2025_12_11_000001_make_student_id_nullable_in_users_table',1);
INSERT INTO migrations VALUES(20,'2025_12_11_000002_make_course_and_year_level_nullable_in_students_table',2);
INSERT INTO migrations VALUES(21,'2026_12_13_000000_add_copies_to_books_table',3);
INSERT INTO migrations VALUES(22,'2026_12_13_000001_add_registration_document_to_students_table',4);
INSERT INTO migrations VALUES(23,'2026_12_14_002638_create_reservations_table',5);
