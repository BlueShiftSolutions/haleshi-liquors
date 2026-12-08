
# Haleshi Liquors owner guide

## Sign in

Open the administrator sign-in page and use the email and password your developer provisioned. For the Windows preview, start it with **start-dev.ps1** and open [local administrator sign-in](http://127.0.0.1:8000/admin/login). Select **Sign out** when you finish, especially on a shared device.

## Add a product

1. Open **Categories**, add a category if needed, then go to **Products → Add product**.
2. Enter the product name, brand, category and an accurate description. The website creates a URL automatically. Leave Advanced URL settings alone unless you intend to change the URL.
3. Enter the bottle size in millilitres, the NPR price and the stock checkbox. Use **Add bottle size** for additional sizes. Each size has its own price and stock. For example, 1,200.00 and 1,20,000.00 are accepted.
4. Add a clear first photo and describe what it shows. Use a JPEG, PNG or WebP up to 5 MiB and four megapixels. Choose **Create draft**. If the form returns an error, correct the field shown and reselect the photo.
5. On the draft page, review the details and choose **Publish product** when ready. In production, the developer must also complete the release approval for the reviewed product before customers can see it.

## Update prices, stock and images

Find the product under **Products** by name, brand, category or stock. Open **Edit**, update the appropriate bottle size, and choose **Save product**. If the form says someone changed the product, reload the saved version and review it before entering your changes again.

Use **Product images** to upload, replace, move or remove photos. The first photo is the cover image. Use your own product photography and describe it in the image description field.

## Manage categories and hours

Use **Categories** to add categories and move them up or down in the catalogue. Reassign every product in a category before deleting it.

Use **Store settings → Opening hours** to add a day and opening and closing times in Nepal local time. Add a second interval for a day with a break. For a shift that ends after midnight, choose **Closes next day**. Leave unconfirmed contact details and location blank.

## Publish, archive and restore

- **Publish product** lists an approved item immediately.
- **Move to drafts** takes it off the storefront while you revise it.
- **Archive product** removes it from the storefront and keeps the record and photos. To recover it, filter Products by **Archived** and select **Restore as draft**.
- Historical URLs redirect only while the product is publicly available. Editing a product name keeps its current URL.

## Manage homepage side slideshows

Open **Side Slideshows** and choose **Left slideshow** or **Right slideshow**. Search by product name or brand, select a product, and choose a portrait JPEG, PNG or WebP. Check the preview before saving. Use a tall photo with room around the subject for the 2:5 crop.

Use **Move up** and **Move down** to set the order on each side. Open **Edit slide** to replace a photo, change its product, or temporarily disable the slide. The whole-panel switch controls that side separately. You can use the same product on both sides and assign different photos.

Only eligible published products appear. For a local preview, enable a panel with an active slide and open the loopback homepage at 1280 pixels or wider. The public production feature stays off until the advertising and hosting-policy review is approved. You can prepare slides while it is off.

## Permanently delete a product

Open the product editor and select **Delete product** in **Permanent deletion**. Check the displayed product name, type it exactly, and select **Delete permanently**. **Cancel** closes the confirmation and keeps the product. Deletion also removes bottle sizes, prices, stock records, photos and slideshow assignments. Archive a product when you want the option to restore it.

## Change your password

Open **Password** in the administration menu. Enter your current password and a unique new password of at least 14 characters, then confirm it. Other signed-in sessions are invalidated. If you cannot sign in, ask the trusted operator to reset your account in the terminal.
