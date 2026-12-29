=== Bifo Loyalty Card for WooCommerce ===
Contributors: bifocard
Tags: loyalty, loyalty points, rewards, apple wallet, google wallet
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Loyalty card in Apple Wallet and Google Wallet for stores in Romania. Points for paid orders. Cash on delivery counts only after the customer pays.

== Description ==

Bifo is a loyalty card that lives in Apple Wallet and Google Wallet. Your customers do not install an app: they open the card link, type their name and email, and the card goes into the phone's wallet, like a boarding pass.

It is made for stores in Romania, where many customers pay cash on delivery and some parcels come back. A cash on delivery order gives points only after the customer pays. You can hold the points until the return period ends, and an unusually large order waits for your approval. The same card also works at the counter of a physical shop.

This plugin connects your WooCommerce store to Bifo. It sends the status of each new order to Bifo, and Bifo gives the points to the customer who has your store's card on the same email address as the order.

What the plugin does:

* A paid order gives points right away. If you choose a return period in the Bifo app (7, 14 or 30 days), the points wait until it ends.
* A cash on delivery order gives points only when you mark it "Completed", because that is when the customer pays.
* A cancelled or refunded order loses its points. A partial refund takes back only the refunded part. If the customer already spent the points, the card does not go below zero: the rest comes out of the next order.
* Shipping does not earn points, unless you choose otherwise in the Bifo app.
* It works with points cards and with stamp cards (one stamp per paid order).
* An order above the attention limit of your card does not get points on its own. It waits for your approval in the Bifo app.
* The thank you page and the customer emails ("Processing" and "Completed") get a button that opens your card's page, where the customer adds the card to the phone.
* Orders go to Bifo in the background, through the WooCommerce queue (Action Scheduler). Checkout never waits for Bifo.
* If Bifo does not answer, the plugin tries again after 1 minute, 5 minutes, 30 minutes, 2 hours and 12 hours.
* Compatible with High-Performance Order Storage (HPOS) and with the checkout block.

You need a Bifo account and a card for your store. You can make the card at https://bifo.ro/creeaza?fel=magazin-online in a few minutes. Bifo is free for online stores up to 50 customers with a card.

The plugin screens are in Romanian, because Bifo works with stores in Romania and counts points in lei (RON). An order in another currency waits for your approval in the Bifo app.

= Other platforms and the API =

The same connection works without this plugin. PrestaShop and OpenCart have their own Bifo modules, and any other store can send order statuses with a signed HTTP request. Steps for people and for AI assistants: https://card.bifo.ro/api/magazin/instalare.md. OpenAPI description: https://card.bifo.ro/api/magazin/openapi.json.

= În română =

Bifo este un card de fidelitate în Apple Wallet și Google Wallet. Clientul nu instalează nicio aplicație: deschide linkul cardului, își scrie numele și adresa de e-mail, iar cardul intră în telefon.

Modulul trimite la Bifo starea fiecărei comenzi noi. Bifo dă punctele clientului care are cardul magazinului pe aceeași adresă de e-mail ca în comandă.

* Comanda plătită dă puncte imediat. Dacă alegi în aplicația Bifo un termen de retur (7, 14 sau 30 de zile), punctele intră pe card după el.
* Comanda cu plata la livrare (ramburs) dă puncte abia când o marchezi „Finalizată”.
* Comanda anulată sau returnată își pierde punctele. Rambursarea parțială scade doar partea dată înapoi.
* Transportul nu primește puncte, dacă nu alegi altfel în aplicația Bifo.
* Pagina de mulțumire și mailurile către client au butonul „Pune cardul în telefon”.
* Trimiterea se face în fundal. Checkout-ul nu așteaptă serverul Bifo.

Instalarea: instalezi modulul, iar în aplicația Bifo deschizi „Leagă magazinul”, alegi WooCommerce și apeși „Creează cheia”. Lipești cheia în WooCommerce > Bifo și apeși „Salvează”. Pagina arată „Legătura merge.” când totul e bine.

Bifo e gratuit până la 50 de clienți cu card. Pașii, cu un clip scurt: https://bifo.ro/ajutor/legatura-magazin-online.

== External services ==

This plugin connects to the Bifo service at https://card.bifo.ro, run by E-Spot Divert SRL. Without the service the plugin does nothing: Bifo keeps the cards and gives the points.

The plugin sends nothing until a store administrator pastes a connection key in WooCommerce > Bifo and saves it. After that it sends:

* For each order placed after the key was saved, every time the order status changes or the order is refunded: the order number, the customer's email address, the order total, the shipping cost, the refunded amount, the currency, the status and the time of the change. The plugin does not send the customer's name, phone number, address or products. Bifo keeps the order only if the email address has a card of your store.
* When you save the key, when you press "Verifică legătura", and about once every 12 hours in the background: a signed request that checks the key and reads your card's name, link and type. It sends no customer data.

Every request is signed with your connection key (HMAC-SHA256).

The plugin also adds a suggested paragraph to Settings > Privacy, which you can copy into your store's privacy policy.

Bifo terms of use: https://bifo.ro/termeni
Bifo privacy policy: https://bifo.ro/confidentialitate

== Installation ==

1. In WordPress, go to Plugins > Add New, search for "Bifo Loyalty Card", then install and activate the plugin. You can also upload the zip file at Plugins > Add New > Upload Plugin.
2. In the Bifo app, open "Leagă magazinul" (Connect the store), choose WooCommerce and press "Creează cheia" (Create the key). Copy the key: the app shows it only once.
3. In WooCommerce > Bifo, paste the key and press "Salvează" (Save). The page shows "Legătura merge." (The connection works.) when everything is right.

From then on, every new order goes to Bifo on its own.

== Frequently Asked Questions ==

= Do my customers need to install an app? =

No. The card goes into Apple Wallet on iPhone and Google Wallet on Android.

= Does the plugin send my old orders? =

No. It sends only the orders placed after you saved the key.

= When does the customer get the points? =

When the payment is confirmed. For cash on delivery, when you mark the order "Completed". If you choose a return period in the Bifo app, the points wait until it ends.

= Where can I see what the plugin sent? =

In WooCommerce > Bifo, under "Ultimele trimiteri" (Latest sends). When Bifo does not receive an order, the plugin also adds a note to the order.

= Does it slow down checkout? =

No. Checkout only adds the order to the WooCommerce background queue. The request to Bifo leaves later.

= I installed Bifo from the bifo-woocommerce.zip file. What do I do? =

Deactivate the old "Bifo" plugin. While it is active, this plugin waits and shows a notice. This plugin uses the same key. If you delete the old plugin, WordPress also deletes the key it saved, so create a new key in the Bifo app and paste it in WooCommerce > Bifo.

= What happens when I delete the plugin? =

The plugin deletes its key, its settings, its log and its queue. Your orders stay untouched. If the old "Bifo" plugin is still installed, this data stays, because both plugins use it. It is deleted together with the old plugin.

= Can a developer or an AI assistant connect a store without this plugin? =

Yes. The API is public: https://card.bifo.ro/api/magazin/instalare.md and https://card.bifo.ro/api/magazin/openapi.json.

== Changelog ==

= 1.1.1 =
* Deleting this plugin no longer removes the connection key while the old Bifo plugin from bifo-woocommerce.zip is still installed. Both plugins use the same key.

= 1.1.0 =
* New name and folder for WordPress.org: Bifo Loyalty Card for WooCommerce (bifo-loyalty-card-for-woocommerce).
* The readme is in English, with a section in Romanian, and lists the data sent to Bifo.
* The settings form sanitizes the key and the request method.
* While the old Bifo plugin from bifo-woocommerce.zip is active, this plugin waits and shows a notice, so the site does not load the same functions twice.

= 1.0.2 =
* A cash on delivery order goes to Bifo as new until it is "Completed", so the points come only after the customer pays.

= 1.0.1 =
* The texts say "Creează cheia", like the button in the Bifo app, and say that the points go on the card at payment.

= 1.0.0 =
* First version.

== Upgrade Notice ==

= 1.1.1 =
Safe removal when the old Bifo plugin is still installed.

= 1.1.0 =
If you installed Bifo from bifo-woocommerce.zip, deactivate that plugin. This one uses the same key.
