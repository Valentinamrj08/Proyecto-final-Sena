ALTER TABLE pedidos
    ADD COLUMN IF NOT EXISTS telefono_contacto VARCHAR(20) NULL AFTER total,
    ADD COLUMN IF NOT EXISTS tipo_entrega ENUM('domicilio', 'recoger') NOT NULL DEFAULT 'recoger' AFTER telefono_contacto,
    ADD COLUMN IF NOT EXISTS direccion_entrega VARCHAR(255) NULL AFTER tipo_entrega,
    ADD COLUMN IF NOT EXISTS metodo_pago ENUM('efectivo', 'nequi') NOT NULL DEFAULT 'efectivo' AFTER direccion_entrega,
    ADD COLUMN IF NOT EXISTS costo_domicilio DECIMAL(10, 2) NOT NULL DEFAULT 0 AFTER metodo_pago;
