CREATE PROCEDURE resumen(IN p_sede INT,IN p_desde DATE,IN p_hasta DATE)
BEGIN
 SELECT d.solicitud_id,d.version+1 version,d.pasajeros,d.total,d.libres_origen,d.libres_destino,d.fecha
 FROM decision d JOIN solicitud s ON s.id=d.solicitud_id
 WHERE s.sede_id=p_sede AND d.resultado='confirmada' AND DATE(d.fecha) BETWEEN p_desde AND p_hasta
 ORDER BY d.fecha;
END
