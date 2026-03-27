<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ChatTestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Use vendor ID 1 as test (adjust if needed)
        $vendorId = 1;

        $vendor = \App\Models\Vendor::find($vendorId);
        if (!$vendor) {
            echo "No vendor found with ID $vendorId\n";
            return;
        }
        echo "Creating test data for vendor: " . $vendor->slug . " (ID: " . $vendor->_id . ")\n";

        // Create Messenger contacts
        $messengerContact1 = \App\Models\MessengerContact::updateOrCreate(
            ['vendors__id' => $vendor->_id, 'messenger_id' => '1000000001'],
            [
                'uid' => \YesSecurity::generateUid(),
                'vendors__id' => $vendor->_id,
                'messenger_id' => '1000000001',
                'full_name' => 'María García',
                'profile_pic_url' => 'https://i.pravatar.cc/150?img=1',
                'phone_number' => '+34600100001',
                'email' => 'maria.garcia@example.com',
                'last_message_at' => Carbon::now()->subHours(2),
                'created_at' => Carbon::now()->subDays(7),
                'updated_at' => Carbon::now()->subHours(2),
            ]
        );

        $messengerContact2 = \App\Models\MessengerContact::updateOrCreate(
            ['vendors__id' => $vendor->_id, 'messenger_id' => '1000000002'],
            [
                'uid' => \YesSecurity::generateUid(),
                'vendors__id' => $vendor->_id,
                'messenger_id' => '1000000002',
                'full_name' => 'Carlos López',
                'profile_pic_url' => 'https://i.pravatar.cc/150?img=2',
                'phone_number' => '+34600100002',
                'email' => 'carlos.lopez@example.com',
                'last_message_at' => Carbon::now()->subHours(5),
                'created_at' => Carbon::now()->subDays(10),
                'updated_at' => Carbon::now()->subHours(5),
            ]
        );

        // Create Instagram contacts
        $instagramContact1 = \App\Models\InstagramContact::updateOrCreate(
            ['vendors__id' => $vendor->_id, 'instagram_id' => '178414000001'],
            [
                'uid' => \YesSecurity::generateUid(),
                'vendors__id' => $vendor->_id,
                'instagram_id' => '178414000001',
                'username' => 'laura_garcia_insta',
                'full_name' => 'Laura García',
                'profile_pic_url' => 'https://i.pravatar.cc/150?img=3',
                'bio' => 'Amante de la fotografía y los viajes ✈️📸',
                'phone_number' => '+34600100003',
                'email' => 'laura.garcia@example.com',
                'last_message_at' => Carbon::now()->subHours(1),
                'created_at' => Carbon::now()->subDays(5),
                'updated_at' => Carbon::now()->subHours(1),
            ]
        );

        $instagramContact2 = \App\Models\InstagramContact::updateOrCreate(
            ['vendors__id' => $vendor->_id, 'instagram_id' => '178414000002'],
            [
                'uid' => \YesSecurity::generateUid(),
                'vendors__id' => $vendor->_id,
                'instagram_id' => '178414000002',
                'username' => 'pedro_martinez_insta',
                'full_name' => 'Pedro Martínez',
                'profile_pic_url' => 'https://i.pravatar.cc/150?img=4',
                'bio' => 'Entrepreneur | Tech enthusiast 💻🚀',
                'phone_number' => '+34600100004',
                'email' => 'pedro.martinez@example.com',
                'last_message_at' => Carbon::now()->subHours(4),
                'created_at' => Carbon::now()->subDays(8),
                'updated_at' => Carbon::now()->subHours(4),
            ]
        );

        // Create Messenger messages
        $this->createMessengerMessages($vendor, $messengerContact1, $messengerContact2);
        $this->createInstagramMessages($vendor, $instagramContact1, $instagramContact2);

        echo "Test data created for vendor\n";
    }

    private function createMessengerMessages($vendor, $contact1, $contact2)
    {
        $messages = [
            // Conversation with María García
            ['messenger_contacts__id' => $contact1->_id, 'vendors__id' => $vendor->_id, 'message' => 'Hola María, ¿cómo estás?', 'is_incoming_message' => false, 'created_at' => Carbon::now()->subHours(2)->subMinutes(30)],
            ['messenger_contacts__id' => $contact1->_id, 'vendors__id' => $vendor->_id, 'message' => '¡Hola Hector! Todo muy bien, gracias por preguntar. ¿Y tú qué tal?', 'is_incoming_message' => true, 'created_at' => Carbon::now()->subHours(2)->subMinutes(25)],
            ['messenger_contacts__id' => $contact1->_id, 'vendors__id' => $vendor->_id, 'message' => 'Muy bien también, gracias. Te escribo porque vi que estás interesada en el catálogo de productos.', 'is_incoming_message' => false, 'created_at' => Carbon::now()->subHours(2)->subMinutes(20)],
            ['messenger_contacts__id' => $contact1->_id, 'vendors__id' => $vendor->_id, 'message' => '¡Sí! Me interesa mucho. ¿Podrías enviarme el catálogo actualizado?', 'is_incoming_message' => true, 'created_at' => Carbon::now()->subHours(2)->subMinutes(15)],
            ['messenger_contacts__id' => $contact1->_id, 'vendors__id' => $vendor->_id, 'message' => '¡Claro! Ya te lo estoy enviando por aquí mismo.', 'is_incoming_message' => false, 'created_at' => Carbon::now()->subHours(2)->subMinutes(10)],
            ['messenger_contacts__id' => $contact1->_id, 'vendors__id' => $vendor->_id, 'message' => '¡Perfecto! Muchas gracias Hector, lo reviso y te aviso.', 'is_incoming_message' => true, 'created_at' => Carbon::now()->subHours(2)],

            // Conversation with Carlos López
            ['messenger_contacts__id' => $contact2->_id, 'vendors__id' => $vendor->_id, 'message' => 'Buenos días Carlos, ¿has tenido tiempo de revisar la propuesta?', 'is_incoming_message' => false, 'created_at' => Carbon::now()->subHours(5)->subMinutes(45)],
            ['messenger_contacts__id' => $contact2->_id, 'vendors__id' => $vendor->_id, 'message' => 'Buenos días Hector. Sí, la revisé y me parece muy interesante. Tengo algunas dudas.', 'is_incoming_message' => true, 'created_at' => Carbon::now()->subHours(5)->subMinutes(40)],
            ['messenger_contacts__id' => $contact2->_id, 'vendors__id' => $vendor->_id, 'message' => '¡Claro! Cuéntame tus dudas, con gusto te aclaro.', 'is_incoming_message' => false, 'created_at' => Carbon::now()->subHours(5)->subMinutes(35)],
            ['messenger_contacts__id' => $contact2->_id, 'vendors__id' => $vendor->_id, 'message' => 'Principalmente me interesa saber sobre los tiempos de entrega.', 'is_incoming_message' => true, 'created_at' => Carbon::now()->subHours(5)->subMinutes(30)],
            ['messenger_contacts__id' => $contact2->_id, 'vendors__id' => $vendor->_id, 'message' => 'Los tiempos de entrega son: 3-5 días hábiles para Madrid y 5-7 días para el resto de España.', 'is_incoming_message' => false, 'created_at' => Carbon::now()->subHours(5)->subMinutes(25)],
            ['messenger_contacts__id' => $contact2->_id, 'vendors__id' => $vendor->_id, 'message' => 'Perfecto, eso me funciona bien. ¿Puedo pagar con tarjeta?', 'is_incoming_message' => true, 'created_at' => Carbon::now()->subHours(5)->subMinutes(20)],
            ['messenger_contacts__id' => $contact2->_id, 'vendors__id' => $vendor->_id, 'message' => '¡Sí! Aceptamos todas las tarjetas y también Bizum y PayPal.', 'is_incoming_message' => false, 'created_at' => Carbon::now()->subHours(5)],
        ];

        foreach ($messages as $msg) {
            \App\Models\MessengerMessageLog::create($msg);
        }
    }

    private function createInstagramMessages($vendor, $contact1, $contact2)
    {
        $messages = [
            // Conversation with Laura García
            ['instagram_contacts__id' => $contact1->_id, 'vendors__id' => $vendor->_id, 'message' => 'Hola Laura! Vi tu perfil y me encanta tu estilo.', 'is_incoming_message' => false, 'created_at' => Carbon::now()->subHours(1)->subMinutes(50)],
            ['instagram_contacts__id' => $contact1->_id, 'vendors__id' => $vendor->_id, 'message' => '¡Muchas gracias Hector! 😊 Me hace ilusión que te guste', 'is_incoming_message' => true, 'created_at' => Carbon::now()->subHours(1)->subMinutes(45)],
            ['instagram_contacts__id' => $contact1->_id, 'vendors__id' => $vendor->_id, 'message' => 'La verdad es que tienes muy buen gusto. Te quería preguntar si estarías interesada en colaborar con mi marca de ropa.', 'is_incoming_message' => false, 'created_at' => Carbon::now()->subHours(1)->subMinutes(40)],
            ['instagram_contacts__id' => $contact1->_id, 'vendors__id' => $vendor->_id, 'message' => '¡Wow! Sí, claro que me interesa. ¿De qué tipo de colaboración hablamos?', 'is_incoming_message' => true, 'created_at' => Carbon::now()->subHours(1)->subMinutes(35)],
            ['instagram_contacts__id' => $contact1->_id, 'vendors__id' => $vendor->_id, 'message' => 'Pensaba en que pruebes algunos de nuestros diseños y si te gustan, podamos hacer contenido juntos.', 'is_incoming_message' => false, 'created_at' => Carbon::now()->subHours(1)->subMinutes(30)],
            ['instagram_contacts__id' => $contact1->_id, 'vendors__id' => $vendor->_id, 'message' => '¡Me encanta la idea! ¡Hagámoslo!', 'is_incoming_message' => true, 'created_at' => Carbon::now()->subHours(1)],

            // Conversation with Pedro Martínez
            ['instagram_contacts__id' => $contact2->_id, 'vendors__id' => $vendor->_id, 'message' => 'Hola Pedro, ¿cómo va todo con el proyecto?', 'is_incoming_message' => false, 'created_at' => Carbon::now()->subHours(4)->subMinutes(55)],
            ['instagram_contacts__id' => $contact2->_id, 'vendors__id' => $vendor->_id, 'message' => 'Hector! Pues va avanzando bien. Ya tengo el 80% completado.', 'is_incoming_message' => true, 'created_at' => Carbon::now()->subHours(4)->subMinutes(50)],
            ['instagram_contacts__id' => $contact2->_id, 'vendors__id' => $vendor->_id, 'message' => '¡Genial! Me alegra mucho escuchar eso. ¿Crees que podrás entregarlo el viernes?', 'is_incoming_message' => false, 'created_at' => Carbon::now()->subHours(4)->subMinutes(45)],
            ['instagram_contacts__id' => $contact2->_id, 'vendors__id' => $vendor->_id, 'message' => 'Sí, sin problema. El viernes lo tengo listo para revisión.', 'is_incoming_message' => true, 'created_at' => Carbon::now()->subHours(4)->subMinutes(40)],
            ['instagram_contacts__id' => $contact2->_id, 'vendors__id' => $vendor->_id, 'message' => '¡Perfecto! Quedo a la espera entonces. Avísame si necesitas algo más.', 'is_incoming_message' => false, 'created_at' => Carbon::now()->subHours(4)->subMinutes(35)],
            ['instagram_contacts__id' => $contact2->_id, 'vendors__id' => $vendor->_id, 'message' => 'Gracias Hector, te aviso.', 'is_incoming_message' => true, 'created_at' => Carbon::now()->subHours(4)],
        ];

        foreach ($messages as $msg) {
            \App\Models\InstagramMessageLog::create($msg);
        }
    }
}
