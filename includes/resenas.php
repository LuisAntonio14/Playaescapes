<?php
/**
 * Reseñas (testimonios) de clientes para la sección "Lo que dicen quienes ya viajaron" del Inicio.
 * - Menú "Reseñas" en el administrador: una reseña por cliente.
 * - Título = nombre del cliente. Cuadro "Datos de la reseña": estrellas, texto, ciudad y hotel.
 * - En el Inicio salen las publicadas, por Orden y luego de la más nueva a la más vieja.
 * - Se traducen con Polylang como las promociones: cada idioma muestra sus propias reseñas.
 * Solo deben cargarse reseñas reales de clientes, con su permiso.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function pe_registrar_resenas() {
	register_post_type( 'pe_resena', array(
		'labels'       => array(
			'name'               => 'Reseñas',
			'singular_name'      => 'Reseña',
			'add_new'            => 'Agregar reseña',
			'add_new_item'       => 'Agregar reseña',
			'edit_item'          => 'Editar reseña',
			'search_items'       => 'Buscar reseñas',
			'not_found'          => 'Todavía no hay reseñas.',
			'not_found_in_trash' => 'No hay reseñas en la papelera.',
			'all_items'          => 'Todas las reseñas',
		),
		'public'       => false,
		'show_ui'      => true,
		'show_in_menu' => true,
		'menu_icon'    => 'dashicons-star-filled',
		'supports'     => array( 'title', 'page-attributes' ),
	) );
}
add_action( 'init', 'pe_registrar_resenas' );

// Polylang: las reseñas se traducen (cada idioma tiene las suyas).
function pe_resenas_en_polylang( $tipos ) {
	$tipos['pe_resena'] = 'pe_resena';
	return $tipos;
}
add_filter( 'pll_get_post_types', 'pe_resenas_en_polylang' );

// El texto de la reseña es distinto en cada idioma: no se copia a la traducción.
function pe_resenas_no_copiar_texto( $metas ) {
	return array_values( array_diff( (array) $metas, array( '_pe_resena_texto' ) ) );
}
add_filter( 'pll_copy_post_metas', 'pe_resenas_no_copiar_texto', 20 );

// Texto de ejemplo en el título.
function pe_resenas_titulo_ejemplo( $texto, $post ) {
	return 'pe_resena' === $post->post_type ? 'Nombre del cliente, por ejemplo: Ana Martínez' : $texto;
}
add_filter( 'enter_title_here', 'pe_resenas_titulo_ejemplo', 10, 2 );

// ===== Cuadro "Datos de la reseña" =====

function pe_resenas_metabox() {
	add_meta_box( 'pe_datos_resena', 'Datos de la reseña', 'pe_resenas_metabox_html', 'pe_resena', 'normal', 'high' );
}
add_action( 'add_meta_boxes', 'pe_resenas_metabox' );

function pe_resenas_metabox_html( $post ) {
	wp_nonce_field( 'pe_guardar_resena', 'pe_resena_nonce' );

	$estrellas = (int) get_post_meta( $post->ID, '_pe_resena_estrellas', true );
	$estrellas = $estrellas >= 1 && $estrellas <= 5 ? $estrellas : 5;
	$texto     = (string) get_post_meta( $post->ID, '_pe_resena_texto', true );
	$ciudad    = (string) get_post_meta( $post->ID, '_pe_resena_ciudad', true );
	$hotel     = (string) get_post_meta( $post->ID, '_pe_resena_hotel', true );
	$hoteles   = function_exists( 'pe_lista_hoteles' ) ? pe_lista_hoteles() : array();
	?>
	<div class="pe-ayuda-panel">
		<p><strong>Dónde se ve:</strong> en el Inicio, sección «Lo que dicen quienes ya viajaron». Se muestran tres a la vez; si hay más, aparecen flechas para pasarlas.</p>
		<p class="description">En el título va el nombre del cliente. Carga solo reseñas reales y con permiso del cliente. Para que salgan en inglés, crea la versión en inglés de cada reseña (las estrellas, la ciudad y el hotel se copian solos). El campo Orden (a la derecha) decide cuál sale primero: el número más bajo va antes.</p>
	</div>

	<div class="pe-campos-panel">
		<div class="pe-campos-grupo">
			<h4>Calificación</h4>
			<fieldset class="pe-estrellas" aria-label="Estrellas">
				<?php for ( $n = 5; $n >= 1; $n-- ) : ?>
					<input type="radio" id="pe-estrella-<?php echo esc_attr( $n ); ?>" name="pe_resena_estrellas" value="<?php echo esc_attr( $n ); ?>" <?php checked( $estrellas, $n ); ?>>
					<label for="pe-estrella-<?php echo esc_attr( $n ); ?>" title="<?php echo esc_attr( $n . ( 1 === $n ? ' estrella' : ' estrellas' ) ); ?>">&#9733;</label>
				<?php endfor; ?>
			</fieldset>
			<p class="description">Da clic en la estrella que corresponde.</p>
		</div>

		<div class="pe-campos-grupo">
			<h4>Reseña</h4>
			<p>
				<label for="pe_resena_texto"><strong>Lo que dijo el cliente</strong></label>
				<textarea id="pe_resena_texto" name="pe_resena_texto" rows="4" class="large-text" maxlength="300" placeholder="Ejemplo: Cotizamos por WhatsApp y en menos de 2 horas ya teníamos tres opciones con precios."><?php echo esc_textarea( $texto ); ?></textarea>
				<span class="description">Sin comillas: se ponen solas. Máximo 300 caracteres; lo ideal son dos o tres líneas.</span>
			</p>
		</div>

		<div class="pe-campos-grupo">
			<h4>Debajo del nombre</h4>
			<p>
				<label for="pe_resena_ciudad"><strong>Ciudad</strong></label><br>
				<input type="text" id="pe_resena_ciudad" name="pe_resena_ciudad" class="regular-text" value="<?php echo esc_attr( $ciudad ); ?>" placeholder="Ejemplo: Monterrey">
			</p>
			<p>
				<label for="pe_resena_hotel"><strong>Hotel donde se hospedó</strong></label><br>
				<select id="pe_resena_hotel" name="pe_resena_hotel">
					<option value="">Ninguno</option>
					<?php foreach ( $hoteles as $nombre ) : ?>
						<option value="<?php echo esc_attr( $nombre ); ?>" <?php selected( $hotel, $nombre ); ?>><?php echo esc_html( $nombre ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
			<p class="description">Sale así: <em>Monterrey · Sandos Finisterra</em>.</p>
		</div>
	</div>

	<style>
		.pe-estrellas { display: inline-flex; flex-direction: row-reverse; gap: 2px; margin: 0; padding: 0; border: 0; }
		.pe-estrellas input { position: absolute; opacity: 0; width: 1px; height: 1px; }
		.pe-estrellas label { color: #c3c4c7; font-size: 32px; line-height: 1; cursor: pointer; }
		.pe-estrellas input:checked ~ label,
		.pe-estrellas label:hover,
		.pe-estrellas label:hover ~ label { color: #f59e0b; }
		.pe-estrellas input:focus-visible + label { outline: 2px solid #2271b1; outline-offset: 2px; }
	</style>
	<?php
}

function pe_resenas_guardar( $post_id ) {
	if ( ! isset( $_POST['pe_resena_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['pe_resena_nonce'] ) ), 'pe_guardar_resena' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$estrellas = isset( $_POST['pe_resena_estrellas'] ) ? absint( $_POST['pe_resena_estrellas'] ) : 5;
	update_post_meta( $post_id, '_pe_resena_estrellas', min( 5, max( 1, $estrellas ) ) );
	update_post_meta( $post_id, '_pe_resena_texto', isset( $_POST['pe_resena_texto'] ) ? sanitize_textarea_field( wp_unslash( $_POST['pe_resena_texto'] ) ) : '' );
	update_post_meta( $post_id, '_pe_resena_ciudad', isset( $_POST['pe_resena_ciudad'] ) ? sanitize_text_field( wp_unslash( $_POST['pe_resena_ciudad'] ) ) : '' );

	$hotel   = isset( $_POST['pe_resena_hotel'] ) ? sanitize_text_field( wp_unslash( $_POST['pe_resena_hotel'] ) ) : '';
	$hoteles = function_exists( 'pe_lista_hoteles' ) ? pe_lista_hoteles() : array();
	update_post_meta( $post_id, '_pe_resena_hotel', in_array( $hotel, $hoteles, true ) ? $hotel : '' );
}
add_action( 'save_post_pe_resena', 'pe_resenas_guardar' );

// ===== Columnas de la lista =====

function pe_resenas_columnas( $columnas ) {
	$nuevas = array();
	foreach ( $columnas as $clave => $nombre ) {
		if ( 'date' === $clave ) {
			$nuevas['pe_estrellas'] = 'Estrellas';
			$nuevas['pe_resena']    = 'Reseña';
			$nuevas['pe_origen']    = 'Ciudad · Hotel';
		}
		$nuevas[ $clave ] = 'title' === $clave ? 'Cliente' : $nombre;
	}
	return $nuevas;
}
add_filter( 'manage_pe_resena_posts_columns', 'pe_resenas_columnas' );

function pe_resenas_columna( $columna, $post_id ) {
	if ( 'pe_estrellas' === $columna ) {
		$n = (int) get_post_meta( $post_id, '_pe_resena_estrellas', true );
		echo '<span style="color:#f59e0b;font-size:16px;" aria-label="' . esc_attr( $n . ' de 5' ) . '">' . esc_html( str_repeat( '★', $n ) ) . '</span>';
	} elseif ( 'pe_resena' === $columna ) {
		$texto = (string) get_post_meta( $post_id, '_pe_resena_texto', true );
		echo '' === $texto ? '<span style="color:#b32d2e;">Falta el texto</span>' : esc_html( wp_trim_words( $texto, 14 ) );
	} elseif ( 'pe_origen' === $columna ) {
		echo esc_html( pe_resena_detalle( $post_id ) );
	}
}
add_action( 'manage_pe_resena_posts_custom_column', 'pe_resenas_columna', 10, 2 );

// ===== Datos para el tema =====

// "Ciudad · Hotel" (lo que haya).
function pe_resena_detalle( $post_id ) {
	$partes = array_filter( array(
		trim( (string) get_post_meta( $post_id, '_pe_resena_ciudad', true ) ),
		trim( (string) get_post_meta( $post_id, '_pe_resena_hotel', true ) ),
	) );
	return implode( ' · ', $partes );
}

// Reseñas publicadas del idioma actual, listas para pintar en el Inicio.
function pe_resenas_inicio( $maximo = 12 ) {
	$consulta = new WP_Query( array(
		'post_type'      => 'pe_resena',
		'post_status'    => 'publish',
		'posts_per_page' => $maximo,
		'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
		'no_found_rows'  => true,
	) );

	$resenas = array();
	foreach ( $consulta->posts as $post ) {
		$texto = trim( (string) get_post_meta( $post->ID, '_pe_resena_texto', true ) );
		if ( '' === $texto ) {
			continue;
		}
		$estrellas = (int) get_post_meta( $post->ID, '_pe_resena_estrellas', true );
		$resenas[] = array(
			'estrellas' => $estrellas >= 1 && $estrellas <= 5 ? $estrellas : 5,
			'texto'     => $texto,
			'nombre'    => get_the_title( $post ),
			'detalle'   => pe_resena_detalle( $post->ID ),
		);
	}
	return $resenas;
}

// Textos fijos de la sección (se traducen en Textos del sitio).
function pe_resenas_textos() {
	if ( ! function_exists( 'pll_register_string' ) ) {
		return;
	}
	foreach ( array( 'Testimonios', 'Lo que dicen quienes *ya viajaron*', 'Reseñas anteriores', 'Siguientes reseñas', 'de 5 estrellas' ) as $texto ) {
		pll_register_string( 'Inicio', $texto, 'PlayaEscapes' );
	}
}
add_action( 'init', 'pe_resenas_textos' );
