<?php
defined( 'ABSPATH' ) || exit;

/**
 * «Trámites por situaciones»: the procedures of the town hall grouped by what the visitor is going through («me empadrono»,
 * «voy a hacer obras»…), instead of by department.
 *
 * Nothing new is built: it brings together the procedures of the lists below and the services of the electronic office from inc/services.php and inc/search.php. Only permanent procedures are
 * listed: the yearly calls for grants change their address every year and stay in the full list.
 *
 * @package Aranda_de_Duero
 */

/**
 * Address of a procedure in the catalogue of the electronic office.
 *
 * @param string $id Number of the procedure (DETALLE).
 * @return string
 */
function aranda_de_duero_sede_procedure_url( $id ) {
	return aranda_de_duero_sede_url( '/sta/CarpetaPublic/doEvent?APP_CODE=STA&PAGE_CODE=CATALOGO&DETALLE=' . $id );
}

/**
 * The permanent procedures: slug, title, description, synonyms and, when the procedure is no longer explained in this site, its
 * number in the electronic office. With that number the cards lead to the office and so does the old address `/tramite/<slug>/`.
 *
 * @return array<string, array<int, string>>
 */
function aranda_de_duero_procedure_rows() {
	return array(
		'padron'       => array( 'informacion-de-documentacion-requerida-para-altas-cambio-de-domicilio-renovacion-confirmacion-en-padron-de-habitantes', __( 'Altas y cambios en el padrón', 'aranda-de-duero' ), __( 'Alta, cambio de domicilio, renovación y documentos necesarios.', 'aranda-de-duero' ), 'padron empadronamiento empadronarme alta baja cambio domicilio renovacion confirmacion mudanza' ),
		'veladores'    => array( 'solicitud-de-autorizacion-renovacion-para-la-instalacion-de-veladores-en-la-via-publica-y-o-licencia-de-obra-de-cerramiento-de-terraza-con-construccion-ligera', __( 'Veladores y terrazas', 'aranda-de-duero' ), __( 'Pide o renueva la autorización, o cierra la terraza.', 'aranda-de-duero' ), 'velador veladores terraza terrazas bar hosteleria cerramiento licencia obra' ),
		'ite'          => array( 'solicitud-para-el-acceso-al-registro-municipal-de-i-t-e', __( 'Inspección técnica de edificios (ITE)', 'aranda-de-duero' ), __( 'Presenta la inspección de tu edificio.', 'aranda-de-duero' ), 'ite inspeccion tecnica edificios registro municipal', '6269004131923185699500' ),
		'via-publica'  => array( 'solicitud-de-ocupacion-de-via-publica', __( 'Ocupación de la vía pública por obras', 'aranda-de-duero' ), __( 'Contenedores, andamios, vallas o materiales.', 'aranda-de-duero' ), 'ocupacion via publica calle vallas contenedor andamio tasa terrenos materiales construccion obra' ),
		'ambiental'    => array( 'modelo-comunicacion-ambiental-antes-inicio-actividad-inocua', __( 'Comunicación ambiental', 'aranda-de-duero' ), __( 'Para abrir una actividad que no necesita licencia ambiental.', 'aranda-de-duero' ), 'ambiental actividad inocua negocio local abrir apertura comunicacion', '6269004131923192799500' ),
		'inicio-lic'   => array( 'comunicacion-de-inicio-de-actividad-sometida-a-licencia-ambiental', __( 'Inicio de actividad', 'aranda-de-duero' ), __( 'Avisa antes de abrir, si ya tienes la licencia ambiental.', 'aranda-de-duero' ), 'ambiental actividad licencia inicio abrir apertura negocio local', '6269004131923190899500' ),
		'licencia-amb' => array( 'solicitud-de-licencia-ambiental', __( 'Licencia ambiental', 'aranda-de-duero' ), __( 'Para actividades que pueden causar molestias o riesgos.', 'aranda-de-duero' ), 'licencia ambiental actividad negocio local abrir apertura', '6269004131923188599500' ),
		'parcelacion'  => array( 'solicitud-de-parcelacion-o-segregacion', __( 'Parcelación o segregación', 'aranda-de-duero' ), __( 'Licencia para dividir una finca.', 'aranda-de-duero' ), 'parcelacion segregacion parcela finca terreno', '6269004131923165999500' ),
		'derribo'      => array( 'solicitud-de-derribo', __( 'Derribo', 'aranda-de-duero' ), __( 'Licencia para demoler una construcción.', 'aranda-de-duero' ), 'derribo demolicion demoler edificio', '6269004131923152899500' ),
		'primera-ocup' => array( 'solicitud-de-primera-ocupacion', __( 'Primera ocupación', 'aranda-de-duero' ), __( 'Declaración responsable al terminar la obra.', 'aranda-de-duero' ), 'primera ocupacion vivienda habitabilidad obra nueva', '6269004138474046105225' ),
		'obra-mayor'   => array( 'solicitud-de-obra-mayor', __( 'Obra mayor', 'aranda-de-duero' ), __( 'Licencia para construir, ampliar o hacer una reforma integral.', 'aranda-de-duero' ), 'obra obras mayor licencia construir reforma edificar construccion', '6269004131923150599500' ),
		'matrimonio'   => array( 'solicitud-para-contraer-matrimonio-civil', __( 'Matrimonio civil', 'aranda-de-duero' ), __( 'Solicita casarte en el Ayuntamiento.', 'aranda-de-duero' ), 'matrimonio civil boda bodas contraer', '6269004131922831999500' ),
		'catastro'     => array( 'punto-de-informacion-catastral', __( 'Punto de información catastral', 'aranda-de-duero' ), __( 'Consultas y certificados del Catastro.', 'aranda-de-duero' ), 'catastro catastral informacion punto parcela referencia' ),
		'plusvalia'    => array( 'impuesto-plus-valias', __( 'Plusvalía: declaración', 'aranda-de-duero' ), __( 'Si vendes, donas o heredas un inmueble urbano.', 'aranda-de-duero' ), 'plusvalia plusvalias incremento valor terrenos impuesto venta herencia', '6269004152662353505225' ),
		'ibi'          => array( 'impuesto-sobre-bienes-inmuebles-i-b-i', __( 'Impuesto sobre bienes inmuebles (IBI)', 'aranda-de-duero' ), __( 'Pago, bonificaciones y domiciliación.', 'aranda-de-duero' ), 'ibi bienes inmuebles impuesto vivienda contribucion recibo' ),
		'ivtm'         => array( 'impuesto-sobre-vehiculos-de-traccion-mecanica', __( 'Impuesto de vehículos', 'aranda-de-duero' ), __( 'Exenciones, bonificaciones, cambio de domicilio y bajas.', 'aranda-de-duero' ), 'ivtm vehiculos traccion mecanica impuesto coche circulacion' ),
	);
}

/**
 * Where the old address of a procedure that moved to the electronic office must lead, or '' when it is not one of those.
 *
 * @param string $path Path of the request, with or without slashes.
 * @return string
 */
function aranda_de_duero_moved_procedure_redirect_target( $path ) {
	$path = trim( (string) $path, '/' );
	foreach ( aranda_de_duero_procedure_rows() as $row ) {
		if ( isset( $row[4] ) && 'tramite/' . $row[0] === $path ) {
			return aranda_de_duero_sede_procedure_url( $row[4] );
		}
	}

	return '';
}

/**
 * The permanent procedures as cards: those with their own page in this site and those that live in the electronic office.
 *
 * @return array<string, array{title: string, text: string, url: string, new_tab: bool, keywords: string}>
 */
function aranda_de_duero_portal_procedures() {
	$procedures = array();
	foreach ( aranda_de_duero_procedure_rows() as $key => $row ) {
		$procedures[ $key ] = array(
			'title'    => $row[1],
			'text'     => $row[2],
			'url'      => isset( $row[4] ) ? aranda_de_duero_sede_procedure_url( $row[4] ) : home_url( '/tramite/' . $row[0] . '/' ),
			'new_tab'  => isset( $row[4] ),
			'keywords' => $row[3],
		);
	}

	return $procedures;
}

/**
 * Where «Trámites por situaciones» is: the page with that slug when it exists and is published, '' until then.
 *
 * @return string
 */
function aranda_de_duero_situations_url() {
	return aranda_de_duero_page_url( 'tramites-por-situaciones' );
}

/**
 * A service or procedure by its exact title, searching the shortcuts, the payment services, the office pages and the procedures.
 *
 * @param string $title Title.
 * @return array{title: string, text: string, url: string, new_tab: bool}|null
 */
function aranda_de_duero_service_by_title( $title ) {
	$candidates = array_merge( aranda_de_duero_quick_access(), aranda_de_duero_service_directory(), array_values( aranda_de_duero_portal_procedures() ) );
	foreach ( aranda_de_duero_payment_services() as $group ) {
		$candidates = array_merge( $candidates, $group['items'] );
	}

	foreach ( $candidates as $candidate ) {
		if ( $candidate['title'] === $title ) {
			return array(
				'title'   => $candidate['title'],
				'text'    => $candidate['text'],
				'url'     => $candidate['url'],
				'new_tab' => $candidate['new_tab'],
			);
		}
	}

	return null;
}

/**
 * The situations of the page, each with the services and procedures that help in it.
 *
 * @return array<int, array{title: string, items: array<int, array{title: string, text: string, url: string, new_tab: bool}>}>
 */
function aranda_de_duero_situations() {
	$procedures = aranda_de_duero_portal_procedures();

	$groups = array(
		array(
			'title' => __( 'Me empadrono o cambio de domicilio', 'aranda-de-duero' ),
			'items' => array( $procedures['padron'], 'Certificado de padrón', 'Cita previa', 'Documentos habitualmente solicitados' ),
		),
		array(
			'title' => __( 'Me caso', 'aranda-de-duero' ),
			'items' => array( $procedures['matrimonio'], 'Cita previa' ),
		),
		array(
			'title' => __( 'Quiero abrir o tengo un negocio', 'aranda-de-duero' ),
			'items' => array( $procedures['ambiental'], $procedures['licencia-amb'], $procedures['inicio-lic'], $procedures['veladores'], $procedures['via-publica'], 'Ayudas y subvenciones' ),
		),
		array(
			'title' => __( 'Voy a hacer obras o construir', 'aranda-de-duero' ),
			'items' => array( $procedures['obra-mayor'], $procedures['derribo'], $procedures['parcelacion'], $procedures['primera-ocup'], $procedures['via-publica'], $procedures['catastro'], $procedures['ite'] ),
		),
		array(
			'title' => __( 'Pago mis impuestos y tasas', 'aranda-de-duero' ),
			'items' => array( $procedures['ibi'], $procedures['ivtm'], $procedures['plusvalia'], 'Pagos y recibos', 'Calendario fiscal', 'Ordenanzas fiscales y municipales' ),
		),
		array(
			'title' => __( 'Busco empleo o ayudas', 'aranda-de-duero' ),
			'items' => array( 'Empleo público', 'Ayudas y subvenciones' ),
		),
		array(
			'title' => __( 'Quiero presentar un documento o una queja', 'aranda-de-duero' ),
			'items' => array( 'Documentación para un expediente en trámite', 'Oficinas de asistencia en materia de registro', 'Validación de documentos', 'Quejas y sugerencias', 'Notificaciones electrónicas' ),
		),
	);

	// Entries given by title are looked up; one that no longer exists is left out instead of breaking the page.
	foreach ( $groups as $index => $group ) {
		$items = array();
		foreach ( $group['items'] as $item ) {
			$resolved = is_array( $item ) ? $item : aranda_de_duero_service_by_title( $item );
			if ( null !== $resolved ) {
				$items[] = array(
					'title'   => $resolved['title'],
					'text'    => $resolved['text'],
					'url'     => $resolved['url'],
					'new_tab' => $resolved['new_tab'],
				);
			}
		}
		$groups[ $index ]['items'] = $items;
	}

	/**
	 * Filters the situations shown in «Trámites por situaciones».
	 *
	 * @param array $groups Groups, each with a `title` and its `items`.
	 */
	return apply_filters( 'aranda_de_duero_situations', $groups );
}

/**
 * The two full lists, shown at the end of the page for whoever does not find their situation.
 *
 * @return array<int, array{title: string, text: string, url: string, new_tab: bool}>
 */
function aranda_de_duero_more_procedures() {
	return array(
		array(
			'title'   => __( 'Los trámites más usados', 'aranda-de-duero' ),
			'text'    => __( 'Los más usados y los demás, por temas.', 'aranda-de-duero' ),
			'url'     => home_url( '/tramites/' ),
			'new_tab' => false,
		),
		array(
			'title'   => __( 'Catálogo de trámites de la sede', 'aranda-de-duero' ),
			'text'    => __( 'El catálogo completo, organizado por materias, en la sede electrónica.', 'aranda-de-duero' ),
			'url'     => aranda_de_duero_catalog_url(),
			'new_tab' => true,
		),
	);
}

/**
 * The page «Trámites» (/tramites/): the most used procedures of the electronic office first, then the rest by subject.
 *
 * Chosen by the number of times each one was presented in the office between 2025-01-01 and 2026-12-26.
 *
 * @return array<int, array{title: string, items: array<int, array{title: string, text: string, url: string, new_tab: bool, note: string}>}>
 */
function aranda_de_duero_procedure_groups() {
	$own    = aranda_de_duero_portal_procedures();
	$office = static function ( $title, $text, $id ) {
		return aranda_de_duero_directory_entry( $title, $text, aranda_de_duero_sede_procedure_url( $id ), '' );
	};

	$groups = array(
		array(
			'title' => __( 'Los más usados', 'aranda-de-duero' ),
			'items' => array(
				$office( __( 'Aportar documentos', 'aranda-de-duero' ), __( 'Añade documentos a un expediente ya abierto.', 'aranda-de-duero' ), '6269004131670985405225' ),
				$office( __( 'Quejas y sugerencias', 'aranda-de-duero' ), __( 'Envía una queja, una reclamación o una sugerencia.', 'aranda-de-duero' ), '6269004131922795699500' ),
				$office( __( 'Certificado de empadronamiento', 'aranda-de-duero' ), __( 'Pide un certificado o un volante.', 'aranda-de-duero' ), '6269004131922830599500' ),
				$own['plusvalia'],
				$office( __( 'Declaración responsable de obras', 'aranda-de-duero' ), __( 'Para obras que no necesitan licencia.', 'aranda-de-duero' ), '6269004131923176799500' ),
				aranda_de_duero_directory_entry( __( 'Oposiciones y empleo', 'aranda-de-duero' ), __( 'Consulta los procesos abiertos y cómo apuntarte.', 'aranda-de-duero' ), home_url( '/tema/oposiciones-y-empleo/' ), '', false ),
			),
		),
		array(
			'title' => __( 'Padrón', 'aranda-de-duero' ),
			'items' => array( $own['padron'] ),
		),
		array(
			'title' => __( 'Obras y edificios', 'aranda-de-duero' ),
			'items' => array( $own['obra-mayor'], $own['primera-ocup'], $own['ite'], $own['via-publica'] ),
		),
		array(
			'title' => __( 'Negocios y proveedores', 'aranda-de-duero' ),
			'items' => array(
				$own['ambiental'],
				$own['veladores'],
				$office( __( 'Presentar una factura', 'aranda-de-duero' ), __( 'Para proveedores del Ayuntamiento.', 'aranda-de-duero' ), '6269004155469107905225' ),
				$office( __( 'Oferta para un contrato menor', 'aranda-de-duero' ), __( 'Presenta tu oferta al Ayuntamiento.', 'aranda-de-duero' ), '6269004152658546405225' ),
			),
		),
		array(
			'title' => __( 'Impuestos y catastro', 'aranda-de-duero' ),
			'items' => array(
				$own['ibi'],
				$own['ivtm'],
				$office( __( 'Plusvalía: comunicación', 'aranda-de-duero' ), __( 'Si compras o donas un inmueble urbano.', 'aranda-de-duero' ), '6269004152662353705225' ),
				$own['catastro'],
			),
		),
		array(
			'title' => __( 'Acceso al casco histórico', 'aranda-de-duero' ),
			'items' => array(
				$office( __( 'Reparto y carga', 'aranda-de-duero' ), __( 'Carga, descarga y reparto a domicilio.', 'aranda-de-duero' ), '6269004157865454205225' ),
				$office( __( 'Obras y mudanzas', 'aranda-de-duero' ), __( 'Obras, montajes y mudanzas.', 'aranda-de-duero' ), '6269004157865626805225' ),
				$office( __( 'Garajes', 'aranda-de-duero' ), __( 'Si tienes garaje en la zona.', 'aranda-de-duero' ), '6269004157865597905225' ),
				$office( __( 'Residentes', 'aranda-de-duero' ), __( 'Si vives en la zona.', 'aranda-de-duero' ), '6269004157864938805225' ),
			),
		),
		array(
			'title' => __( 'Espacios y eventos', 'aranda-de-duero' ),
			'items' => array(
				$office( __( 'Espacios municipales', 'aranda-de-duero' ), __( 'Pide usar un espacio del Ayuntamiento.', 'aranda-de-duero' ), '6269004131923216899500' ),
				$office( __( 'Instalaciones deportivas', 'aranda-de-duero' ), __( 'Para clubes locales y centros docentes.', 'aranda-de-duero' ), '6269004131923218899500' ),
				$office( __( 'Eventos en la vía pública', 'aranda-de-duero' ), __( 'Actividades culturales, recreativas y ferias.', 'aranda-de-duero' ), '6269004131926608899500' ),
			),
		),
		array(
			'title' => __( 'Cementerio y Policía Local', 'aranda-de-duero' ),
			'items' => array(
				$office( __( 'Inhumación', 'aranda-de-duero' ), __( 'Nichos, panteones y columbarios.', 'aranda-de-duero' ), '6269004134205756805225' ),
				$office( __( 'Copia de un atestado', 'aranda-de-duero' ), __( 'Para particulares y compañías de seguros.', 'aranda-de-duero' ), '6269004133055504105225' ),
			),
		),
		array(
			'title' => __( '¿No está aquí?', 'aranda-de-duero' ),
			'items' => array(
				aranda_de_duero_directory_entry( __( 'Catálogo completo', 'aranda-de-duero' ), __( 'Todos los trámites, organizados por materias.', 'aranda-de-duero' ), aranda_de_duero_catalog_url(), '' ),
			),
		),
	);

	$situations = aranda_de_duero_situations_url();
	if ( '' !== $situations ) {
		$groups[ count( $groups ) - 1 ]['items'][] = aranda_de_duero_directory_entry( __( 'Trámites por situaciones', 'aranda-de-duero' ), __( 'Me caso, abro un negocio, hago obras…', 'aranda-de-duero' ), $situations, '', false );
	}

	// Everything that opens in a new tab on this page is in the electronic office, and the card says so.
	foreach ( $groups as $index => $group ) {
		foreach ( $group['items'] as $position => $item ) {
			$groups[ $index ]['items'][ $position ]['note'] = $item['new_tab'] ? __( 'En la sede electrónica', 'aranda-de-duero' ) : '';
		}
	}

	return $groups;
}
