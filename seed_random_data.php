<?php
/**
 * seed_random_data.php — one-off CLI dev tool to populate the `lostnfound`
 * database with random-but-realistic users, items, claims, and comments for
 * local testing / browsing. Not part of the app; delete when no longer needed.
 *
 * Usage (from project root, with XAMPP/WAMP MySQL running):
 *   php seed_random_data.php
 *
 * Safe to re-run: it only INSERTs, never truncates. Re-running just adds
 * another batch of random rows on top of whatever is already there.
 */

require __DIR__ . '/config/config.php';
require __DIR__ . '/config/db.php';

function rand_item(array $arr) {
    return $arr[array_rand($arr)];
}

// ---------------------------------------------------------------------
// Word lists
// ---------------------------------------------------------------------

$first_names = [
    'Aisha', 'Rafi', 'Tanvir', 'Nusrat', 'Farhan', 'Mim', 'Sabbir', 'Priya',
    'Kamal', 'Nadia', 'Imran', 'Sadia', 'Arif', 'Lamia', 'Zayan', 'Rakib',
    'Tania', 'Hasan', 'Mahin', 'Ruma', 'Shuvo', 'Nafisa', 'Omar', 'Rina',
    'Tashfia', 'Jubayer', 'Mehnaz', 'Rezwan', 'Nabila', 'Shakil', 'Farzana',
    'Anik', 'Proma', 'Sajid',
];

$last_names = [
    'Ahmed', 'Rahman', 'Khan', 'Islam', 'Hossain', 'Chowdhury', 'Karim',
    'Akter', 'Siddique', 'Alam', 'Uddin', 'Begum', 'Haque', 'Sarker',
    'Chakma', 'Talukder', 'Bhuiyan', 'Molla', 'Sultana', 'Reza',
];

$locations = [
    'Library, 2nd floor', 'Main Cafeteria', 'Central Auditorium',
    'CSE Building, Room 301', 'Main Gate', 'Sports Complex',
    'Parking Lot B', 'Admin Building Lobby', 'Student Lounge',
    'Bus Stop near Gate 2', 'Business Faculty Corridor', 'Computer Lab 4',
    'Exam Hall 3', 'Rooftop Garden', 'Football Field',
    'Science Building Stairwell', 'Photocopy Shop near Gate 1',
    'Central Prayer Room', 'Basketball Court', 'Registrar\'s Office',
];

$holding_locations = [
    'Security Office, Main Gate', 'Library Front Desk',
    'Admin Building Reception', 'Student Affairs Office',
    'CSE Department Office', 'Cafeteria Counter',
];

$comment_bodies = [
    'Is this still available?', 'I think I saw something similar near the library.',
    'Please check with the security office too.', 'Following up — any updates on this?',
    'I lost something very similar last week, can you share more photos?',
    'Message me, I might have info about this.', 'Hope you get it back soon!',
    'Was this near the east entrance?', 'Contacted you via the details listed, please check.',
    'Same thing happened to me last semester.', 'Can you confirm the color?',
    'I handed something matching this to the admin office yesterday.',
];

$claim_messages = [
    'This is mine — it has a small scratch near the bottom left corner and I can describe what\'s saved inside.',
    'I lost this exact item around the same date and location. The strap has a tiny tear on one side.',
    'I can verify ownership — there\'s a sticker on the back and my initials scratched underneath.',
    'This matches what I lost. I still have the receipt and can describe the serial number.',
    'I recognize this from the photo — the case has a small dent on the corner from a fall last month.',
    'That\'s mine, I can tell you exactly what\'s inside the front pocket and describe the keychain attached.',
    'I lost this near that spot on that day. It has my name written faintly on the inside tag.',
    'This is definitely mine — I can describe the lock screen wallpaper and a hairline crack on the edge.',
];

$item_catalog = [
    'Electronics'      => ['iPhone 13', 'Dell Laptop Charger', 'Wireless Earbuds (boAt)', 'Samsung Galaxy Buds', 'USB-C Power Bank', 'Casio Scientific Calculator fx-991', 'Bluetooth Speaker', 'Laptop Mouse'],
    'ID Card'          => ['University Student ID Card', 'National ID Card', 'Business Faculty ID Card', 'Library Membership Card'],
    'Books & Notes'    => ['Calculus Textbook', 'Physics Lecture Notes (Handwritten)', 'Organic Chemistry Lab Manual', 'Data Structures Textbook', 'Spiral Notebook (Blue Cover)'],
    'Bags'             => ['Black Backpack', 'Grey Messenger Bag', 'Gym Duffel Bag', 'Laptop Sleeve Bag', 'Canvas Tote Bag'],
    'Keys'             => ['Bunch of House Keys', 'Motorbike Key with Red Keychain', 'Locker Key #214', 'Bicycle Lock Key'],
    'Clothing'         => ['Blue Hoodie', 'Denim Jacket', 'Sports Jersey (No. 10)', 'Grey Cap', 'Woolen Scarf'],
    'Wallet & Purse'   => ['Brown Leather Wallet', 'Black Purse', 'Card Holder Wallet', 'Small Coin Pouch'],
    'Jewellery'        => ['Silver Bracelet', 'Gold Earring (single)', 'Wristwatch (Casio)', 'Beaded Necklace'],
    'Water Bottle'     => ['Steel Water Bottle (Milton)', 'Blue Sipper Bottle', 'Pink Water Bottle', 'Insulated Flask'],
    'Other'            => ['Black Umbrella', 'Spectacles Case', 'Prescription Glasses', 'Scientific Calculator', 'Table Lamp (Small)'],
];

$detail_sentences = [
    'It has a small scratch on the back.', 'There\'s a sticker on it.',
    'The strap is slightly frayed.', 'It was inside a black pouch.',
    'No visible markings, but I can describe distinguishing details privately.',
    'It has a faint stain near one corner.', 'A keychain was attached to it.',
    'It was inside a plastic cover.', 'There\'s a small dent on one side.',
    'It smells faintly of a specific perfume/cologne.',
];

// ---------------------------------------------------------------------
// 1. Users
// ---------------------------------------------------------------------

$existing_emails = array_flip($pdo->query('SELECT email FROM users')->fetchAll(PDO::FETCH_COLUMN));
$password_hash = password_hash('password123', PASSWORD_DEFAULT); // shared demo password for all seeded users

$insert_user = $pdo->prepare(
    'INSERT INTO users (name, email, password, role, created_at) VALUES (?, ?, ?, "student", ?)'
);

$want_new_users = 14;
$new_user_ids = [];
$attempts = 0;
while (count($new_user_ids) < $want_new_users && $attempts < $want_new_users * 6) {
    $attempts++;
    $first = rand_item($first_names);
    $last = rand_item($last_names);
    $name = "$first $last";
    $email = strtolower($first . '.' . $last . random_int(1, 999) . '@campus.edu');
    if (isset($existing_emails[$email])) {
        continue;
    }
    $existing_emails[$email] = true;

    $created_at = date('Y-m-d H:i:s', time() - random_int(0, 150 * 86400));
    $insert_user->execute([$name, $email, $password_hash, $created_at]);
    $new_user_ids[] = (int) $pdo->lastInsertId();
}

$student_rows = $pdo->query("SELECT id, email FROM users WHERE role = 'student'")->fetchAll();
$all_student_ids = array_map(fn($r) => (int) $r['id'], $student_rows);
$email_by_id = [];
foreach ($student_rows as $r) {
    $email_by_id[(int) $r['id']] = $r['email'];
}

if (count($all_student_ids) < 2) {
    fwrite(STDERR, "Not enough student users to seed items/claims — aborting.\n");
    exit(1);
}

// ---------------------------------------------------------------------
// 2. Items
// ---------------------------------------------------------------------

$insert_item = $pdo->prepare(
    'INSERT INTO items (user_id, title, category, description, status, item_date, location, holding_location, contact_info, image, is_resolved, created_at)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, 0, ?)'
);

$want_items = 45;
$items = [];

for ($i = 0; $i < $want_items; $i++) {
    $owner = rand_item($all_student_ids);
    $category = array_rand($item_catalog);
    $title = rand_item($item_catalog[$category]);
    $status = random_int(0, 1) === 0 ? 'lost' : 'found';

    $created_ts = time() - random_int(0, 60 * 86400);
    $item_ts = $created_ts - random_int(0, 5 * 86400);
    $item_date = date('Y-m-d', $item_ts);
    $created_at = date('Y-m-d H:i:s', $created_ts);

    $location = rand_item($locations);
    $holding_location = $status === 'found' ? rand_item($holding_locations) : null;

    $verb = $status === 'lost' ? 'Lost my' : 'Found a';
    $tail = $status === 'lost'
        ? 'If found, please reach out — happy to describe more details to confirm it\'s mine.'
        : 'Message me with a description to confirm it\'s yours before pickup.';
    $description = sprintf(
        '%s %s near %s on %s. %s %s',
        $verb,
        strtolower($title),
        $location,
        date('M j, Y', $item_ts),
        rand_item($detail_sentences),
        $tail
    );

    $contact_info = $email_by_id[$owner];

    $insert_item->execute([
        $owner, $title, $category, $description, $status,
        $item_date, $location, $holding_location, $contact_info, $created_at,
    ]);

    $items[] = [
        'id'         => (int) $pdo->lastInsertId(),
        'user_id'    => $owner,
        'status'     => $status,
        'created_at' => $created_at,
    ];
}

// ---------------------------------------------------------------------
// 3. Comments
// ---------------------------------------------------------------------

$insert_comment = $pdo->prepare(
    'INSERT INTO comments (item_id, user_id, body, created_at) VALUES (?, ?, ?, ?)'
);

$comment_count = 0;
foreach ($items as $item) {
    $n = random_int(0, 4);
    $item_created_ts = strtotime($item['created_at']);
    for ($j = 0; $j < $n; $j++) {
        $commenter = rand_item($all_student_ids);
        $body = rand_item($comment_bodies);
        $created_at = date('Y-m-d H:i:s', random_int($item_created_ts, time()));
        $insert_comment->execute([$item['id'], $commenter, $body, $created_at]);
        $comment_count++;
    }
}

// ---------------------------------------------------------------------
// 4. Claims (respecting: no self-claims, one claim per user per item,
//    at most one approved claim per item — mirrors claims/update.php logic)
// ---------------------------------------------------------------------

$insert_claim = $pdo->prepare(
    'INSERT INTO claims (item_id, user_id, message, status, created_at) VALUES (?, ?, ?, ?, ?)'
);
$resolve_item = $pdo->prepare('UPDATE items SET is_resolved = 1 WHERE id = ?');
$reject_other_pending = $pdo->prepare(
    "UPDATE claims SET status = 'rejected' WHERE item_id = ? AND status = 'pending'"
);

shuffle($items);
$claim_target = (int) round(count($items) * 0.6); // ~60% of items receive claims
$items_for_claims = array_slice($items, 0, $claim_target);
$claim_count = 0;
$resolved_count = 0;

foreach ($items_for_claims as $item) {
    $possible_claimants = array_values(array_diff($all_student_ids, [$item['user_id']]));
    if (!$possible_claimants) {
        continue;
    }
    shuffle($possible_claimants);
    $num_claims = random_int(1, min(2, count($possible_claimants)));
    $claimants = array_slice($possible_claimants, 0, $num_claims);
    $item_created_ts = strtotime($item['created_at']);
    $has_approved = false;

    foreach ($claimants as $claimant) {
        $roll = random_int(1, 100);
        if (!$has_approved && $roll <= 25) {
            $status = 'approved';
            $has_approved = true;
        } elseif ($roll <= 45) {
            $status = 'rejected';
        } else {
            $status = 'pending';
        }

        $message = rand_item($claim_messages);
        $created_at = date('Y-m-d H:i:s', random_int($item_created_ts, time()));

        try {
            $insert_claim->execute([$item['id'], $claimant, $message, $status, $created_at]);
            $claim_count++;
        } catch (PDOException $e) {
            continue; // duplicate (item_id, user_id) — skip
        }
    }

    if ($has_approved) {
        $resolve_item->execute([$item['id']]);
        $reject_other_pending->execute([$item['id']]);
        $resolved_count++;
    }
}

// ---------------------------------------------------------------------
// Summary
// ---------------------------------------------------------------------

echo "Seed complete:\n";
echo '  users added:      ' . count($new_user_ids) . "\n";
echo '  items added:      ' . count($items) . "\n";
echo '  comments added:   ' . $comment_count . "\n";
echo '  claims added:     ' . $claim_count . "\n";
echo '  items resolved:   ' . $resolved_count . "\n";
echo "  demo login password for all seeded users: password123\n";
