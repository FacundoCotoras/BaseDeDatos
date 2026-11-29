create database pokemon;
use pokemon;

create table usuarios (
    idusuario int auto_increment,
    nombre varchar(100),
    apellido varchar(100),
    correo varchar(150),
    contraseña varchar(255),
    primary key (idusuario)
);

create table partidas (
    idpartida int auto_increment,
    puntoguardado varchar(100),
    tiempodejuego varchar(50),
    idusuario int,
    primary key (idpartida),
    foreign key (idusuario) references usuarios(idusuario)
);

create table Cuidades (
    idcuidad int auto_increment,
    nombre varchar(100),
    primary key (idcuidad)
);

create table gyms (
    idgym int auto_increment,
    consecucion varchar(100),
    idcuidad int,
    primary key (idgym),
    foreign key (idcuidad) references Cuidades(idcuidad)
);

create table guardados (
    idguardado int auto_increment,
    levelcap int,
    idpartida int,
    idgym int,
    fechaguardado datetime,
    primary key (idguardado),
    foreign key (idpartida) references partidas(idpartida),
    foreign key (idgym) references gyms(idgym)
);

create table mochilas (
    idmochila int auto_increment,
    idguardado int,
    primary key (idmochila),
    foreign key (idguardado) references guardados(idguardado)
);

create table objetos (
    idobjeto int auto_increment,
    nombre varchar(100),
    descripcion text,
    cantidad int,
    idmochila int,
    primary key (idobjeto),
    foreign key (idmochila) references mochilas(idmochila)
);

create table tipos (
    idtipo int auto_increment,
    nombre varchar(100),
    primary key (idtipo)
);

create table especies (
    idespecie int auto_increment,
    nombreespecie varchar(100),
    idtipo1 int,
    idtipo2 int,
    primary key (idespecie),
    foreign key (idtipo1) references tipos(idtipo),
    foreign key (idtipo2) references tipos(idtipo)
);

create table rutas (
    idruta int auto_increment,
    nombre varchar(100),
    primary key (idruta)
);

create table `rutas-especies` (
    idruta_especie int auto_increment,
    idruta int,
    idespecie int,
    primary key (idruta_especie),
    foreign key (idruta) references rutas(idruta),
    foreign key (idespecie) references especies(idespecie)
);

create table evoluciones (
    idevolucion int auto_increment,
    idespecie int,
    idespecieevo int,
    condición varchar(100),
    primary key (idevolucion),
    foreign key (idespecie) references especies(idespecie),
    foreign key (idespecieevo) references especies(idespecie)
);

create table movimientos (
    idmovimiento int auto_increment,
    nombre varchar(100),
    idtipo int,
    pp int,
    efecto text,
    daño int,
    curacion int,
    primary key (idmovimiento),
    foreign key (idtipo) references tipos(idtipo)
);

create table `cantidad-movimientos` (
    idcantidad int auto_increment,
    idespecie int,
    idmovimiento int,
    primary key (idcantidad),
    foreign key (idespecie) references especies(idespecie),
    foreign key (idmovimiento) references movimientos(idmovimiento)
);

create table ivs (
    idiv int auto_increment,
    ps int,
    ataque int,
    ataqueespecial int,
    defensa int,
    defensaespecial int,
    velocidad int,
    primary key (idiv)
);

create table pokemones (
    idpokemon int auto_increment,
    nombre varchar(100),
    nivel int,
    altura decimal(5,2),
    peso decimal(5,2),
    idiv int,
    primary key (idpokemon),
    foreign key (idiv) references ivs(idiv)
);

create table pcs (
    idpc int auto_increment,
    idguardado int,
    idpokemon int,
    primary key (idpc),
    foreign key (idguardado) references guardados(idguardado),
    foreign key (idpokemon) references pokemones(idpokemon)
);

drop procedure if exists NuevoUsuario;
drop procedure if exists ValidarSesion;

DELIMITER //
CREATE PROCEDURE NuevoUsuario(IN xcorreo VARCHAR(150), IN xnombre VARCHAR(100), IN xapellido VARCHAR(100), IN xcontrasena VARCHAR(255))
BEGIN
    IF EXISTS (SELECT idusuario FROM usuarios WHERE correo = xcorreo) THEN
        SELECT 1 AS resultado;
    ELSE
        INSERT INTO usuarios (nombre, apellido, correo, `contraseña`)
        VALUES (xnombre, xapellido, xcorreo, SHA2(xcontrasena, 256));
        SELECT 3 AS resultado, LAST_INSERT_ID() AS id;
    END IF;
END//
DELIMITER ;

DELIMITER //
CREATE PROCEDURE ValidarSesion(IN xcorreo VARCHAR(150), IN xcontrasena VARCHAR(255))
BEGIN
    SELECT idusuario, nombre, correo
    FROM usuarios
    WHERE correo = xcorreo AND `contraseña` = SHA2(xcontrasena, 256);
END//
DELIMITER ;

drop procedure if exists NuevaPartida;
drop procedure if exists ListarPartidas;
drop procedure if exists CargarPartida;
drop procedure if exists CapturadosPartida;
drop procedure if exists GuardarPartida;
drop procedure if exists GuardarCapturado;

DELIMITER //
CREATE PROCEDURE NuevaPartida(IN xidusuario INT)
BEGIN
    DECLARE xidpartida INT;

    INSERT INTO partidas (puntoguardado, tiempodejuego, idusuario)
    VALUES ('Pueblo Paleta', '00:00', xidusuario);
    SET xidpartida = LAST_INSERT_ID();

    INSERT INTO guardados (idpartida, fechaguardado)
    VALUES (xidpartida, NOW());

    SELECT xidpartida AS id;
END//
DELIMITER ;

DELIMITER //
CREATE PROCEDURE ListarPartidas(IN xidusuario INT)
BEGIN
    SELECT idpartida, puntoguardado, tiempodejuego,
        (SELECT MAX(fechaguardado) FROM guardados WHERE guardados.idpartida = partidas.idpartida) AS fechaguardado,
        (SELECT COUNT(*) FROM partidas p2 WHERE p2.idusuario = partidas.idusuario AND p2.idpartida <= partidas.idpartida) AS numero
    FROM partidas
    WHERE idusuario = xidusuario
    ORDER BY fechaguardado DESC, idpartida DESC;
END//
DELIMITER ;

DELIMITER //
CREATE PROCEDURE CargarPartida(IN xidpartida INT, IN xidusuario INT)
BEGIN
    SELECT p.puntoguardado, p.tiempodejuego, g.idguardado, g.fechaguardado,
        (SELECT COUNT(*) FROM partidas p2 WHERE p2.idusuario = p.idusuario AND p2.idpartida <= p.idpartida) AS numero
    FROM partidas p
    JOIN guardados g ON g.idpartida = p.idpartida
    WHERE p.idpartida = xidpartida AND p.idusuario = xidusuario
    ORDER BY g.idguardado DESC
    LIMIT 1;
END//
DELIMITER ;

DELIMITER //
CREATE PROCEDURE CapturadosPartida(IN xidguardado INT)
BEGIN
    SELECT po.nombre
    FROM pcs pc
    JOIN pokemones po ON po.idpokemon = pc.idpokemon
    WHERE pc.idguardado = xidguardado;
END//
DELIMITER ;

DELIMITER //
CREATE PROCEDURE GuardarPartida(IN xidpartida INT, IN xidusuario INT, IN xpunto VARCHAR(100), IN xtiempo VARCHAR(50))
BEGIN
    IF EXISTS (SELECT idpartida FROM partidas WHERE idpartida = xidpartida AND idusuario = xidusuario) THEN
        UPDATE partidas SET puntoguardado = xpunto, tiempodejuego = xtiempo
        WHERE idpartida = xidpartida;

        INSERT INTO guardados (idpartida, fechaguardado)
        VALUES (xidpartida, NOW());

        SELECT LAST_INSERT_ID() AS id;
    ELSE
        SELECT 0 AS id;
    END IF;
END//
DELIMITER ;

DELIMITER //
CREATE PROCEDURE GuardarCapturado(IN xidguardado INT, IN xnombre VARCHAR(100))
BEGIN
    INSERT INTO pokemones (nombre) VALUES (xnombre);
    INSERT INTO pcs (idguardado, idpokemon) VALUES (xidguardado, LAST_INSERT_ID());
END//
DELIMITER ;
