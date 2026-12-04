ALTER TABLE productos
    ADD COLUMN IF NOT EXISTS categoria ENUM('comida', 'bebida') NOT NULL DEFAULT 'comida' AFTER descripcion;
