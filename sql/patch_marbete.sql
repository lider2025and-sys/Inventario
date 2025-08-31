USE inventario_db;

-- Agregar campo marbete si no existía
ALTER TABLE inventario
  ADD COLUMN IF NOT EXISTS marbete VARCHAR(100) NULL AFTER descripcion;

-- Índice (si no existe)
CREATE INDEX IF NOT EXISTS idx_inventario_marbete ON inventario(marbete);
